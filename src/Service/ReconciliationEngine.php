<?php
namespace App\Service;

use Doctrine\ORM\EntityManagerInterface;
use App\Entity\BankStatementRecord;
use App\Entity\SalesRecord;
use PhpOffice\PhpSpreadsheet\IOFactory;
use App\Entity\Banco;

class ReconciliationEngine
{
    private EntityManagerInterface $em;

    public function __construct(EntityManagerInterface $em)
    {
        $this->em = $em;
    }

    public function process(string $bankFilePath, string $salesFilePath, ?string $caribeFilePath = null, ?string $provincialFilePath = null): array
    {
        $caribeSpreadsheet = null;
        $caribeSheet = null;
        $caribeEntities = [];
        $matchedCaribeCount = 0;

        $provincialSpreadsheet = null;
        $provincialSheet = null;
        $provincialEntities = [];
        $matchedProvincialCount = 0;

        // --- 0. PROCESAR ESTADO DE CUENTA CARIBE A BANK_STATEMENT_RECORD ---
        if ($caribeFilePath) {
            try {
                $caribeSpreadsheet = IOFactory::load($caribeFilePath);
                $caribeSheet = $caribeSpreadsheet->getActiveSheet();
                $highestRowCaribe = $caribeSheet->getHighestDataRow();

                // Buscar o crear Banco Caribe
                $bancoCaribe = $this->em->getRepository(\App\Entity\Banco::class)->findOneBy(['codigoBanco' => '0114']);
                if (!$bancoCaribe) {
                    $bancoCaribe = new Banco();
                    $bancoCaribe->setCodigoBanco('0114')->setNombreBanco('CARIBE')->setActivo(true);
                    $this->em->persist($bancoCaribe);
                    $this->em->flush();
                }

                // Empezamos en la fila 2 según el archivo enviado (fila 1: num cuenta)
                for ($row = 2; $row <= $highestRowCaribe; $row++) {
                    $tipo = trim(strtoupper((string) $caribeSheet->getCell('D' . $row)->getValue()));
                    if ($tipo !== 'C')
                        continue; // Solo guardar créditos/depósitos

                    $fechaVal = $caribeSheet->getCell('A' . $row)->getFormattedValue(); // ej. '27/02/2026'
                    $ref = $caribeSheet->getCell('B' . $row)->getFormattedValue(); // getFormattedValue resuelve mejor 1,77E+12
                    if (!$ref)
                        $ref = $caribeSheet->getCell('B' . $row)->getValue(); // fallback
                    $desc = $caribeSheet->getCell('C' . $row)->getValue();
                    $monto = $caribeSheet->getCell('E' . $row)->getValue();

                    if (empty($monto) && empty($ref))
                        continue;

                    $record = $this->upsertBankRecord($bancoCaribe, (string) $ref, $monto, $fechaVal, (string) $desc, 'd/m/Y');

                    $caribeEntities[$row] = $record;
                }
                // No llamamos a flush aquí, se consolidará al final
            } catch (\Exception $e) {
                // Ignore parsing errors for Caribe, skip it if invalid
            }
        }

        // --- 0.5 PROCESAR ESTADO DE CUENTA PROVINCIAL A BANK_STATEMENT_RECORD ---
        if ($provincialFilePath) {
            try {
                $provincialSpreadsheet = IOFactory::load($provincialFilePath);
                $provincialSheet = $provincialSpreadsheet->getActiveSheet();
                $highestRowProvincial = $provincialSheet->getHighestDataRow();

                $bancoProvincial = $this->em->getRepository(\App\Entity\Banco::class)->findOneBy(['codigoBanco' => '0108']);
                if (!$bancoProvincial) {
                    $bancoProvincial = new Banco();
                    $bancoProvincial->setCodigoBanco('0108')->setNombreBanco('PROVINCIAL')->setActivo(true);
                    $this->em->persist($bancoProvincial);
                    $this->em->flush();
                }

                // Procesamos desde la fila 1 para adaptarnos si el usuario copia desde los headers o tiene distinto formato
                for ($row = 2; $row <= $highestRowProvincial; $row++) {
                    $abonosRaw = $provincialSheet->getCell('F' . $row)->getValue();
                    if ($abonosRaw === null || trim((string) $abonosRaw) === '')
                        continue;

                    $desc = (string) $provincialSheet->getCell('C' . $row)->getValue();
                    // Ignorar Saldo Anterior y headers (CONCEPTO, F. OPER)
                    if (strpos(strtoupper($desc), 'SALDO ANTERIOR') !== false)
                        continue;
                    if (strpos(strtoupper($desc), 'CONCEPTO') !== false)
                        continue;
                    if (strpos(strtoupper((string) $provincialSheet->getCell('A' . $row)->getValue()), 'F. OPER') !== false)
                        continue;

                    $fechaVal = $provincialSheet->getCell('A' . $row)->getFormattedValue();
                    $ref = $provincialSheet->getCell('B' . $row)->getFormattedValue();
                    if (!$ref)
                        $ref = $provincialSheet->getCell('B' . $row)->getValue();

                    $record = $this->upsertBankRecord($bancoProvincial, (string) $ref, $abonosRaw, $fechaVal, (string) $desc, 'd-m-Y');
                    $provincialEntities[$row] = $record;
                }
            } catch (\Exception $e) {
            }
        }

        $bankSpreadsheet = IOFactory::load($bankFilePath);
        $salesSpreadsheet = IOFactory::load($salesFilePath);

        $bankSheet = $bankSpreadsheet->getActiveSheet();
        $salesSheet = $salesSpreadsheet->getActiveSheet();

        $bancoBanesco = $this->em->getRepository(\App\Entity\Banco::class)->findOneBy(['codigoBanco' => '0134']);
        if (!$bancoBanesco) {
            $bancoBanesco = new Banco();
            $bancoBanesco->setCodigoBanco('0134')->setNombreBanco('BANESCO')->setActivo(true);
            $this->em->persist($bancoBanesco);
            $this->em->flush();
        }

        // 1. Process Bank Excel (Assuming Headers on Row 1: Fecha, Referencia, Descripcion, Monto)
        $highestRowBank = $bankSheet->getHighestDataRow();
        $bankEntities = [];
        for ($row = 2; $row <= $highestRowBank; $row++) {
            $ref = $bankSheet->getCell('B' . $row)->getValue();
            $monto = $bankSheet->getCell('D' . $row)->getValue();
            if (!$ref && !$monto)
                continue; // skip empty

            $d = $bankSheet->getCell('A' . $row)->getFormattedValue();
            $desc = (string) $bankSheet->getCell('C' . $row)->getValue();
            $record = $this->upsertBankRecord($bancoBanesco, (string) $ref, $monto, $d, $desc, 'Y-m-d');
            $bankEntities[$row] = $record;
        }

        // 2. Process Sales Excel (Assuming Headers on Row 1)
        // Col C: Cedula, Col H: Ref, Col F: Monto Bs, Col J: Banco
        $highestRowSales = $salesSheet->getHighestDataRow();
        $salesEntities = [];
        for ($row = 3; $row <= $highestRowSales; $row++) {
            $monto = $salesSheet->getCell('F' . $row)->getValue();
            $ref = $salesSheet->getCell('H' . $row)->getValue();
            $fechaSales = $salesSheet->getCell('A' . $row)->getFormattedValue();
            $nombreRazon = $salesSheet->getCell('B' . $row)->getValue();

            if (!$monto && !$ref)
                continue;

            $cedulaRif = (string) $salesSheet->getCell('C' . $row)->getValue();
            $bancoOriginal = (string) $salesSheet->getCell('J' . $row)->getValue();
            $record = $this->upsertSalesRecord($cedulaRif, (string) $ref, $monto, $fechaSales, (string) $nombreRazon, $bancoOriginal);
            $salesEntities[$row] = $record;
        }

        $this->em->flush(); // Save pending entities to get IDs if needed

        // (Banesco block fetch and append logic was moved entirely BEFORE process banks loop)
        // 3. RECONCILIATION ALGORITHM
        $matchedSalesCount = 0;
        $matchedBankCount = 0;
        $matchedDepositorsCount = 0;

        $banksToSearch = [
            ['entities' => &$bankEntities, 'sheet' => $bankSheet, 'name' => 'BANESCO', 'matched' => &$matchedBankCount],
            ['entities' => &$caribeEntities, 'sheet' => $caribeSheet, 'name' => 'CARIBE', 'matched' => &$matchedCaribeCount],
            ['entities' => &$provincialEntities, 'sheet' => $provincialSheet, 'name' => 'PROVINCIAL', 'matched' => &$matchedProvincialCount]
        ];

        // --- 3.1 RECONCILIAR CON DEPOSITANTES MANUALES (DB) ---
        $depositors = $this->em->getRepository(\App\Entity\DepositorRecord::class)->findAll();
        foreach ($depositors as $depositor) {
            $depMonto = (float) $depositor->getMonto();
            $depCedula = preg_replace('/[^0-9]/', '', (string) $depositor->getCedulaRif());
            $depRef = trim(strtoupper((string) $depositor->getReferencia()));

            if (empty($depCedula) && empty($depRef) && empty($depMonto))
                continue;

            foreach ($banksToSearch as &$bankData) {
                if (!$bankData['sheet'])
                    continue;
                $matchFound = false;

                foreach ($bankData['entities'] as $bRow => $bank) {
                    if ($bank->getEstadoConciliacion() === 'Conciliado')
                        continue;

                    $bankMonto = (float) $bank->getMontoBs();
                    $bankRef = strtoupper((string) $bank->getReferencia());
                    $desc = strtoupper((string) $bank->getDescripcion());

                    $montoMatch = (abs($bankMonto - $depMonto) < 0.99);

                    $cedulaMatch = false;
                    if (!empty($depCedula)) {
                        if (strpos($desc, $depCedula) !== false || strpos($bankRef, $depCedula) !== false) {
                            $cedulaMatch = true;
                        }
                    }

                    $refMatch = false;
                    if (!empty($depRef)) {
                        $bankRef5 = self::getLast4Digits($bankRef);
                        $depRef5 = self::getLast4Digits($depRef);
                        if (!empty($bankRef5) && !empty($depRef5) && $bankRef5 === $depRef5) {
                            $refMatch = true;
                        } elseif (strpos($desc, $depRef) !== false) {
                            $refMatch = true;
                        }
                    }

                    if ($montoMatch && ($cedulaMatch || $refMatch)) {
                        $bank->setEstadoConciliacion('Conciliado');
                        $matchedInfo = [];
                        if ($cedulaMatch)
                            $matchedInfo[] = "CI/RIF: $depCedula";
                        if ($refMatch)
                            $matchedInfo[] = "Ref: $depRef";

                        $bankData['sheet']->setCellValue('M' . $bRow, 'CONCILIADO - Dep DB (' . implode(', ', $matchedInfo) . ')');
                        $bankData['sheet']->getStyle('A' . $bRow . ':M' . $bRow)->getFill()
                            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                            ->getStartColor()->setARGB('FFA6C9EC');

                        $bankData['matched']++;
                        $matchedDepositorsCount++;
                        $matchFound = true;
                        break;
                    }
                }
                if ($matchFound)
                    break;
            }
        }

        // --- 3.2 RECONCILIAR CON ARCHIVO DE VENTAS ---
        foreach ($salesEntities as $sRow => $sale) {
            $sBanco = strtoupper((string) $sale->getBanco());

            $listsToCheck = [];
            if (strpos($sBanco, 'CARIBE') !== false) {
                $listsToCheck[] = ['entities' => &$caribeEntities, 'sheet' => $caribeSheet, 'name' => 'CARIBE', 'matched' => &$matchedCaribeCount];
            } elseif (strpos($sBanco, 'PROVINCIAL') !== false) {
                $listsToCheck[] = ['entities' => &$provincialEntities, 'sheet' => $provincialSheet, 'name' => 'PROVINCIAL', 'matched' => &$matchedProvincialCount];
            } elseif (strpos($sBanco, 'BANESCO') !== false) {
                $listsToCheck[] = ['entities' => &$bankEntities, 'sheet' => $bankSheet, 'name' => 'BANESCO', 'matched' => &$matchedBankCount];
            } else {
                // Si la venta no especifica banco o es otro, buscamos en todos
                $listsToCheck[] = ['entities' => &$bankEntities, 'sheet' => $bankSheet, 'name' => 'BANESCO', 'matched' => &$matchedBankCount];
                $listsToCheck[] = ['entities' => &$caribeEntities, 'sheet' => $caribeSheet, 'name' => 'CARIBE', 'matched' => &$matchedCaribeCount];
                $listsToCheck[] = ['entities' => &$provincialEntities, 'sheet' => $provincialSheet, 'name' => 'PROVINCIAL', 'matched' => &$matchedProvincialCount];
            }

            $saleMonto = (float) $sale->getMontoBs();
            $saleRef = $sale->getNReferencia();
            $saleId = preg_replace('/[^0-9]/', '', (string) $sale->getCedulaRif());

            $matchFound = false;

            foreach ($listsToCheck as &$listData) {
                if (!isset($listData['sheet']) || !$listData['sheet'])
                    continue;

                foreach ($listData['entities'] as $bRow => $bank) {
                    if ($bank->getEstadoConciliacion() === 'Conciliado')
                        continue;

                    $bankMonto = (float) $bank->getMontoBs();
                    $bankRef = $bank->getReferencia();

                    // Rule A: Amount and Reference matching
                    $refMatch = false;
                    if (!empty($saleRef) && !empty($bankRef)) {
                        $bankRef5 = self::getLast4Digits($bankRef);
                        $saleRef5 = self::getLast4Digits($saleRef);
                        if (!empty($bankRef5) && !empty($saleRef5) && $bankRef5 === $saleRef5) {
                            $refMatch = true;
                        }
                    }

                    // Rule B: Extract Cedula/RIF from bank description
                    $idMatch = false;
                    $desc = strtoupper($bank->getDescripcion());
                    if (!empty($saleId)) {
                        if (strpos($desc, $saleId) !== false) {
                            $idMatch = true;
                        }
                    }

                    // If amounts match AND (Reference or ID match) -> Conciliado
                    if (abs($bankMonto - $saleMonto) < 0.99 && ($refMatch || $idMatch)) {
                        $bank->setEstadoConciliacion('Conciliado');
                        $sale->setEstadoConciliacion('Conciliado');
                        $matchFound = true;

                        $listData['sheet']->setCellValue('M' . $bRow, 'CONCILIADO - Fact/Rec: ' . $sRow);
                        $listData['sheet']->getStyle('A' . $bRow . ':M' . $bRow)->getFill()
                            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                            ->getStartColor()->setARGB('FFA6C9EC');

                        $salesSheet->setCellValue('P' . $sRow, 'CONCILIADO con ' . $listData['name'] . ' Ref: ' . $bankRef);
                        $salesSheet->getStyle('A' . $sRow . ':P' . $sRow)->getFill()
                            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                            ->getStartColor()->setARGB('FFA6C9EC');

                        $listData['matched']++;
                        break;
                    }
                }
                if ($matchFound)
                    break;
            }

            if (!$matchFound) {
                $salesSheet->setCellValue('P' . $sRow, 'PENDIENTE');
            }
        }

        $this->em->flush(); // Guarda los updates de todos los match

        // Mark remaining banks as pending
        foreach ($banksToSearch as &$bankData) {
            if (!$bankData['sheet'])
                continue;
            foreach ($bankData['entities'] as $bRow => $bank) {
                if ($bank->getEstadoConciliacion() !== 'Conciliado') {
                    $bankData['sheet']->setCellValue('M' . $bRow, 'PENDIENTE');
                }
            }
        }

        $this->em->flush();

        // Save output to temporary files
        $bankOut = uniqid('banesco_conciliado_') . '.xlsx';
        $salesOut = uniqid('ventas_conciliado_') . '.xlsx';
        $path1 = sys_get_temp_dir() . '/' . $bankOut;
        $path2 = sys_get_temp_dir() . '/' . $salesOut;
        $path3 = null;

        $writer = IOFactory::createWriter($bankSpreadsheet, 'Xlsx');
        $writer->save($path1);

        $writer2 = IOFactory::createWriter($salesSpreadsheet, 'Xlsx');
        $writer2->save($path2);

        if ($caribeSpreadsheet) {
            $caribeOut = uniqid('caribe_conciliado_') . '.xlsx';
            $path3 = sys_get_temp_dir() . '/' . $caribeOut;
            $writer3 = IOFactory::createWriter($caribeSpreadsheet, 'Xlsx');
            $writer3->save($path3);
        }

        $path4 = null;
        if ($provincialSpreadsheet) {
            $provincialOut = uniqid('provincial_conciliado_') . '.xlsx';
            $path4 = sys_get_temp_dir() . '/' . $provincialOut;
            $writer4 = IOFactory::createWriter($provincialSpreadsheet, 'Xlsx');
            $writer4->save($path4);
        }

        return [
            'bankFile' => $path1,
            'salesFile' => $path2,
            'caribeFile' => $path3,
            'provincialFile' => $path4,
            'stats' => [
                'bank_matched' => $matchedBankCount,
                'caribe_matched' => $matchedCaribeCount,
                'provincial_matched' => $matchedProvincialCount,
                'sales_matched' => $matchedSalesCount,
                'depositors_matched' => $matchedDepositorsCount
            ]
        ];
    }

    private function upsertBankRecord(Banco $banco, string $refOriginal, $montoOriginal, $fechaVal, string $desc, string $dateFormat = 'd/m/Y'): BankStatementRecord
    {
        $refFinal = trim((string) $refOriginal);
        if (strpos($refFinal, 'E+') !== false) {
            $refFinal = sprintf('%.0f', (float) $refFinal);
        }

        $montoFinal = null;
        if (is_numeric($montoOriginal)) {
            $montoFinal = (float) $montoOriginal;
        } else {
            $montoVal = str_replace(',', '.', str_replace('.', '', (string) $montoOriginal));
            if (is_numeric($montoVal))
                $montoFinal = (float) $montoVal;
        }

        $dateObj = null;
        if ($fechaVal) {
            try {
                if ($dateFormat === 'd-m-Y') {
                    $dateObj = \DateTime::createFromFormat('d-m-Y', $fechaVal);
                    if (!$dateObj)
                        $dateObj = \DateTime::createFromFormat('d/m/Y', $fechaVal);
                } else {
                    $dateObj = \DateTime::createFromFormat($dateFormat, $fechaVal);
                }
                if (!$dateObj)
                    $dateObj = new \DateTime($fechaVal);
            } catch (\Exception $e) {
            }
        }

        $qb = $this->em->getRepository(BankStatementRecord::class)->createQueryBuilder('b')
            ->where('b.banco = :banco')
            ->andWhere('b.referencia = :ref')
            ->andWhere('b.montoBs = :monto')
            ->setParameter('banco', $banco)
            ->setParameter('ref', $refFinal)
            ->setParameter('monto', $montoFinal);

        if ($dateObj) {
            $qb->andWhere('b.fecha >= :fInicio AND b.fecha <= :fFin')
                ->setParameter('fInicio', $dateObj->format('Y-m-d 00:00:00'))
                ->setParameter('fFin', $dateObj->format('Y-m-d 23:59:59'));
        } else {
            $qb->andWhere('b.fecha IS NULL');
        }

        $record = $qb->getQuery()->setMaxResults(1)->getOneOrNullResult();

        if (!$record) {
            $record = new BankStatementRecord();
            $record->setBanco($banco);
            $record->setReferencia($refFinal);
            if ($montoFinal !== null)
                $record->setMontoBs($montoFinal);
            if ($dateObj !== null)
                $record->setFecha($dateObj);
        }

        $record->setDescripcion($desc);
        $record->setEstadoConciliacion('Pendiente');
        $this->em->persist($record);

        return $record;
    }

    private function upsertSalesRecord(string $cedula, string $refOriginal, $montoOriginal, $fechaVal, string $nombreRazon, string $bancoOriginal): SalesRecord
    {
        $refFinal = trim((string) $refOriginal);
        $cedulaFinal = trim((string) $cedula);

        $montoFinal = null;
        if (is_numeric($montoOriginal)) {
            $montoFinal = (float) $montoOriginal;
        } else {
            $montoVal = str_replace(',', '.', str_replace('.', '', (string) $montoOriginal));
            if (is_numeric($montoVal))
                $montoFinal = (float) $montoVal;
        }

        $qb = $this->em->getRepository(SalesRecord::class)->createQueryBuilder('s')
            ->where('s.cedulaRif = :cedula')
            ->andWhere('s.nReferencia = :ref')
            ->andWhere('s.montoBs = :monto')
            ->setParameter('cedula', $cedulaFinal)
            ->setParameter('ref', $refFinal)
            ->setParameter('monto', $montoFinal);

        $record = $qb->getQuery()->setMaxResults(1)->getOneOrNullResult();

        if (!$record) {
            $record = new SalesRecord();
            $record->setCedulaRif($cedulaFinal);
            $record->setNReferencia($refFinal);
            if ($montoFinal !== null)
                $record->setMontoBs($montoFinal);
        }

        $record->setEstadoConciliacion('Pendiente');
        $record->setNombreRazonSocial($nombreRazon);
        $record->setBanco(trim(strtoupper($bancoOriginal)));

        if ($fechaVal) {
            try {
                $record->setFecha(new \DateTime($fechaVal));
            } catch (\Exception $e) {
            }
        }

        $this->em->persist($record);

        return $record;
    }

    private static function getLast4Digits(?string $ref): string
    {
        if (!$ref)
            return '';
        $digits = preg_replace('/[^0-9]/', '', $ref);
        return substr($digits, -4) ?: '';
    }

    private static function endsWith(string $haystack, string $needle): bool
    {
        $length = strlen($needle);
        if (!$length)
            return true;
        return substr($haystack, -$length) === $needle;
    }
}