<?php

namespace App\Controller;

use App\Entity\DepositorRecord;
use App\Entity\Banco;
use App\Form\DepositorRecordType;
use App\Repository\DepositorRecordRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route; // <-- Importante para anotaciones

/**
 * @Route("/depositors")
 */
class DepositorRecordController extends AbstractController
{
    /**
     * @Route("/", name="app_depositor_index", methods={"GET"})
     */
    public function index(Request $request, DepositorRecordRepository $repo, EntityManagerInterface $em): Response
    {
        $bancos = $em->getRepository(Banco::class)->findAll();
        
        $bancoId = $request->query->get('banco_id');
        $cedula = $request->query->get('cedula');
        $referencia = $request->query->get('referencia');
        $nroControl = $request->query->get('nro_control');
        $periodo = $request->query->get('periodo');

        $records = $repo->findByFilters($bancoId, $cedula, $referencia, $nroControl, $periodo);

        return $this->render('depositor_record/index.html.twig', [
            'depositor_records' => $records,
            'bancos' => $bancos,
            'selected_banco' => $bancoId,
            'cedula' => $cedula,
            'referencia' => $referencia,
            'nro_control' => $nroControl,
            'periodo' => $periodo,
        ]);
    }

    /**
     * @Route("/new", name="app_depositor_new", methods={"GET", "POST"})
     */
    public function new(Request $request, DepositorRecordRepository $repo): Response
    {
        $record = new DepositorRecord();
        $form = $this->createForm(DepositorRecordType::class, $record);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Nota: El método add() suele venir en repositorios generados por MakerBundle
            $repo->add($record, true);

            return $this->redirectToRoute('app_depositor_index');
        }

        // En Symfony 5.4 puedes usar renderForm para manejar el status 422 automáticamente
        return $this->renderForm('depositor_record/new.html.twig', [
            'record' => $record,
            'form' => $form,
        ]);
    }

    /**
     * @Route("/ficha", name="app_depositor_ficha", methods={"GET"})
     */
    public function ficha(Request $request, DepositorRecordRepository $repo): Response
    {
        $q = $request->query->get('q');
        $records = [];
        $studentInfo = null;

        if ($q) {
            $records = $repo->findByControlOrCedula($q);
            if (count($records) > 0) {
                // Guardamos información básica del estudiante encontrado
                $studentInfo = [
                    'nroControl' => $records[0]->getNroControl(),
                    'cedula' => $records[0]->getCedulaRif()
                ];
            }
        }

        // Agrupar los resultados por Año y luego por Mes
        $grouped = [];
        foreach ($records as $record) {
            // Se utiliza un logica de resguardo en caso el campo venga vacío
            $ano = $record->getAnoPago() ?: 'Desconocido';
            $mes = $record->getMesPago() ?: 'Desconocido';

            if (!isset($grouped[$ano])) {
                $grouped[$ano] = [];
            }
            if (!isset($grouped[$ano][$mes])) {
                $grouped[$ano][$mes] = [];
            }
            // Anexamos el registro
            $grouped[$ano][$mes][] = $record;
        }

        // Definimos el orden escolar de los meses (basado en la ficha física)
        $mesesEscolares = [
            'Septiembre', 'Octubre', 'Noviembre', 'Diciembre',
            'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto'
        ];

        return $this->render('depositor_record/ficha.html.twig', [
            'grouped' => $grouped,
            'meses' => $mesesEscolares,
            'studentInfo' => $studentInfo,
            'q' => $q
        ]);
    }

    /**
     * @Route("/{id}/edit", name="app_depositor_edit", methods={"GET", "POST"})
     */
    public function edit(Request $request, DepositorRecord $record, DepositorRecordRepository $repo): Response
    {
        $form = $this->createForm(DepositorRecordType::class, $record);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $repo->add($record, true);

            return $this->redirectToRoute('app_depositor_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->renderForm('depositor_record/edit.html.twig', [
            'record' => $record,
            'form' => $form,
        ]);
    }

    /**
     * @Route("/{id}", name="app_depositor_delete", methods={"POST"})
     */
    public function delete(Request $request, DepositorRecord $record, DepositorRecordRepository $repo): Response
    {
        if ($this->isCsrfTokenValid('delete'.$record->getId(), $request->request->get('_token'))) {
            $repo->remove($record, true);
        }

        return $this->redirectToRoute('app_depositor_index', [], Response::HTTP_SEE_OTHER);
    }
}