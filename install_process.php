<?php
$projectDir = '/var/www/html/sisconciliacion'; // using the linux WSL path corrected by the user
if(!is_dir($projectDir)) {
    // Fallback if running on windows directly
    $projectDir = 'z:/var/www/html/sisconciliacion';
}

$serviceDir = $projectDir . '/src/Service';
@mkdir($serviceDir, 0777, true);

$engineContent = <<<'EOT'
<?php
namespace App\Service;

use Doctrine\ORM\EntityManagerInterface;
use App\Entity\BankStatementRecord;
use App\Entity\SalesRecord;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ReconciliationEngine
{
    private $em;

    public function __construct(EntityManagerInterface $em) {
        $this->em = $em;
    }

    public function process(string $bankFilePath, string $salesFilePath): array
    {
        $bankSpreadsheet = IOFactory::load($bankFilePath);
        $salesSpreadsheet = IOFactory::load($salesFilePath);
        
        $bankSheet = $bankSpreadsheet->getActiveSheet();
        $salesSheet = $salesSpreadsheet->getActiveSheet();

        // 1. Process Bank Excel (Assuming Headers on Row 1: Fecha, Referencia, Descripcion, Monto)
        $highestRowBank = $bankSheet->getHighestDataRow();
        $bankEntities = [];
        for ($row = 2; $row <= $highestRowBank; $row++) {
            $ref = $bankSheet->getCell('B' . $row)->getValue();
            $monto = $bankSheet->getCell('D' . $row)->getValue();
            if (!$ref && !$monto) continue; // skip empty

            $record = new BankStatementRecord();
            $d = $bankSheet->getCell('A' . $row)->getFormattedValue();
            if($d) {
                try {
                    $record->setFecha(new \DateTime($d));
                } catch (\Exception $e) {}
            }
            $record->setReferencia(trim((string)$ref));
            $record->setDescripcion((string)$bankSheet->getCell('C' . $row)->getValue());
            
            // Clean Monto (e.g., "1.200,50" -> "1200.50")
            $montoVal = str_replace(',', '.', str_replace('.', '', (string)$monto));
            if(is_numeric($montoVal)) $record->setMontoBs($montoVal);
            
            $this->em->persist($record);
            $bankEntities[$row] = $record;
        }

        // 2. Process Sales Excel (Assuming Headers on Row 1)
        // Col C: Cedula, Col H: Ref, Col F: Monto Bs, Col J: Banco
        $highestRowSales = $salesSheet->getHighestDataRow();
        $salesEntities = [];
        for ($row = 2; $row <= $highestRowSales; $row++) {
            $monto = $salesSheet->getCell('F' . $row)->getValue();
            $ref = $salesSheet->getCell('H' . $row)->getValue();
            if (!$monto && !$ref) continue;

            $record = new SalesRecord();
            $record->setCedulaRif((string)$salesSheet->getCell('C' . $row)->getValue());
            $record->setNReferencia(trim((string)$ref));
            $record->setBanco(trim(strtoupper((string)$salesSheet->getCell('J' . $row)->getValue())));
            
            $montoVal = str_replace(',', '.', str_replace('.', '', (string)$monto));
            if(is_numeric($montoVal)) $record->setMontoBs($montoVal);
            
            $this->em->persist($record);
            $salesEntities[$row] = $record;
        }

        $this->em->flush(); // Save pending entities to get IDs if needed

        // 3. RECONCILIATION ALGORITHM
        $matchedSalesCount = 0;
        $matchedBankCount = 0;

        foreach ($salesEntities as $sRow => $sale) {
            // Option 1: Ignore non-Banesco? They can be reconciled if required, but let's prioritize
            if ($sale->getBanco() && strpos($sale->getBanco(), 'BANESCO') === false) {
                // If it explicitly says PROVINCIAL etc, maybe skip. But let's check it anyway just in case they put it wrong.
            }

            $saleMonto = (float)$sale->getMontoBs();
            $saleRef = $sale->getNReferencia();
            $saleId = preg_replace('/[^a-zA-Z0-9]/', '', strtoupper($sale->getCedulaRif()));

            $matchFound = false;

            foreach ($bankEntities as $bRow => $bank) {
                if ($bank->getEstadoConciliacion() === 'Conciliado') continue;

                $bankMonto = (float)$bank->getMontoBs();
                $bankRef = $bank->getReferencia();
                
                // Rule A: Amount and Reference matching
                $refMatch = false;
                if (!empty($saleRef) && !empty($bankRef)) {
                    if ($bankRef === $saleRef || self::endsWith($bankRef, ltrim($saleRef, '0'))) {
                        $refMatch = true;
                    }
                }

                // Rule B: Extract Cedula/RIF from bank description
                $idMatch = false;
                $desc = strtoupper($bank->getDescripcion());
                if (!empty($saleId)) {
                    // looking for V014626405 or V14626405
                    if (strpos($desc, $saleId) !== false) {
                        $idMatch = true;
                    }
                }

                // If amounts match AND (Reference or ID match) -> Conciliado
                if (abs($bankMonto - $saleMonto) < 0.01 && ($refMatch || $idMatch)) {
                    $bank->setEstadoConciliacion('Conciliado');
                    $sale->setEstadoConciliacion('Conciliado');
                    $matchFound = true;
                    
                    // Add mark directly to Excel Output in memory
                    $bankSheet->setCellValue('M' . $bRow, 'CONCILIADO - Fact/Rec: ' . $saleRow);
                    $salesSheet->setCellValue('P' . $sRow, 'CONCILIADO con BANESCO Ref: ' . $bankRef);
                    
                    $matchedBankCount++;
                    break;
                }
            }

            if ($matchFound) {
                $matchedSalesCount++;
            } else {
                $salesSheet->setCellValue('P' . $sRow, 'PENDIENTE');
            }
        }

        // Mark remaining bank as pending
        foreach ($bankEntities as $bRow => $bank) {
            if ($bank->getEstadoConciliacion() !== 'Conciliado') {
                $bankSheet->setCellValue('M' . $bRow, 'PENDIENTE');
            }
        }

        $this->em->flush();

        // Save output to temporary files
        $bankOut = uniqid('banesco_conciliado_') . '.xlsx';
        $salesOut = uniqid('ventas_conciliado_') . '.xlsx';
        $path1 = sys_get_temp_dir() . '/' . $bankOut;
        $path2 = sys_get_temp_dir() . '/' . $salesOut;

        $writer = IOFactory::createWriter($bankSpreadsheet, 'Xlsx');
        $writer->save($path1);
        
        $writer2 = IOFactory::createWriter($salesSpreadsheet, 'Xlsx');
        $writer2->save($path2);

        return [
            'bankFile' => $path1,
            'salesFile' => $path2,
            'stats' => ['bank_matched' => $matchedBankCount, 'sales_matched' => $matchedSalesCount]
        ];
    }

    private static function endsWith($haystack, $needle) {
        $length = strlen($needle);
        if (!$length) return true;
        return substr($haystack, -$length) === $needle;
    }
}
EOT;

$controllerContent = <<<'EOT'
<?php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Service\ReconciliationEngine;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

class ImportReconcileController extends AbstractController {
    #[Route('/import', name: 'app_import')]
    public function index(): Response {
        return $this->render('import/index.html.twig');
    }

    #[Route('/import/process', name: 'app_import_process', methods: ['POST'])]
    public function process(Request $request, ReconciliationEngine $engine): Response {
        $bankFile = $request->files->get('bank_statement');
        $salesFile = $request->files->get('sales_record');
        
        if (!$bankFile || !$salesFile) {
            $this->addFlash('error', 'Debes subir ambos archivos para realizar la conciliación.');
            return $this->redirectToRoute('app_import');
        }
        
        try {
            $result = $engine->process($bankFile->getPathname(), $salesFile->getPathname());
            $this->addFlash('success', 'Conciliación completada! Banesco: ' . $result['stats']['bank_matched'] . ' emparejados. Ventas: ' . $result['stats']['sales_matched'] . ' emparejados.');
            
            // For now, downloading Bank output. To download both, a Zip could be returned, or UI can list them.
            // Let's redirect to a success page that provides download links.
            dump($result);die("Exito. Aquí podríamos hacer descargar el archivo ZIP.");
            
        } catch (\Exception $e) {
            $this->addFlash('error', 'Error en el procesamiento: ' . $e->getMessage());
            return $this->redirectToRoute('app_import');
        }
    }
}
EOT;

$controllerContentFinal = str_replace('dump($result);die("Exito. Aquí podríamos hacer descargar el archivo ZIP.");', 
<<<'EOT_IN'
            // Store paths in session to download later
            $request->getSession()->set('download_files', [
                'bank' => $result['bankFile'],
                'sales' => $result['salesFile']
            ]);
            return $this->redirectToRoute('app_import_results');
EOT_IN
, $controllerContent);

$controllerContentFinal = str_replace("class ImportReconcileController extends AbstractController {", 
"class ImportReconcileController extends AbstractController {\n" . 
<<<'EOT_IN'
    #[Route('/import/results', name: 'app_import_results')]
    public function results(Request $request): Response {
        if(!$request->getSession()->has('download_files')) return $this->redirectToRoute('app_import');
        return $this->render('import/results.html.twig');
    }

    #[Route('/import/download/{fileType}', name: 'app_import_download')]
    public function download($fileType, Request $request): Response {
        $files = $request->getSession()->get('download_files');
        if(!$files || !isset($files[$fileType])) return $this->redirectToRoute('app_import');
        
        $path = $files[$fileType];
        $response = new BinaryFileResponse($path);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $fileType . '_conciliado.xlsx');
        return $response;
    }
EOT_IN
, $controllerContentFinal);

file_put_contents($serviceDir . '/ReconciliationEngine.php', $engineContent);
file_put_contents($projectDir . '/src/Controller/ImportReconcileController.php', $controllerContentFinal);

$resultsTwig = <<<'EOT'
{% extends 'base.html.twig' %}
{% block title %}Resultados | SisConciliar{% endblock %}
{% block body %}
<div class="max-w-4xl mx-auto py-12 text-center fade-in">
    <h2 class="text-4xl font-black text-emerald-600 mb-6 drop-shadow-sm">¡Conciliación Completada!</h2>
    <p class="text-lg text-slate-600 mb-10">Descarga ambos archivos Excel con la nueva columna marcando las operaciones procesadas.</p>
    
    <div class="flex flex-col sm:flex-row justify-center gap-6">
        <a href="{{ path('app_import_download', {'fileType': 'bank'}) }}" class="inline-flex items-center px-8 py-4 border border-transparent shadow-[0_10px_20px_rgb(16,185,129,0.3)] text-base font-bold rounded-2xl text-white bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 transform transition hover:-translate-y-1">
            <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            Descargar Banesco Conciliado
        </a>
        <a href="{{ path('app_import_download', {'fileType': 'sales'}) }}" class="inline-flex items-center px-8 py-4 border border-transparent shadow-[0_10px_20px_rgb(59,130,246,0.3)] text-base font-bold rounded-2xl text-white bg-gradient-to-r from-blue-500 to-indigo-500 hover:from-blue-600 hover:to-indigo-600 transform transition hover:-translate-y-1">
            <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            Descargar Ventas Conciliadas
        </a>
    </div>
    
    <div class="mt-12">
        <a href="{{ path('app_dashboard') }}" class="text-slate-500 hover:text-slate-800 font-medium underline transition-colors">Vovler al inicio</a>
    </div>
</div>
{% endblock %}
EOT;

file_put_contents($projectDir . '/templates/import/results.html.twig', $resultsTwig);

echo "Reconciliation Engine installed successfully in Service and Controller!\n";

