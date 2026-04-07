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

    /**
     * @Route("/import/results", name="app_import_results")
     */
    public function results(Request $request): Response {
        if(!$request->getSession()->has('download_files')) {
            return $this->redirectToRoute('app_import');
        }
        return $this->render('import/results.html.twig');
    }

    /**
     * @Route("/import/download/{fileType}", name="app_import_download")
     */
    public function download(string $fileType, Request $request): Response {
        $files = $request->getSession()->get('download_files');
        if(!$files || !isset($files[$fileType])) {
            return $this->redirectToRoute('app_import');
        }
        
        $path = $files[$fileType];
        $response = new BinaryFileResponse($path);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $fileType . '_conciliado.xlsx');
        return $response;
    }

    /**
     * @Route("/import", name="app_import")
     */
    public function index(): Response {
        return $this->render('import/index.html.twig');
    }

    /**
     * @Route("/import/process", name="app_import_process", methods={"POST"})
     */
    public function process(Request $request, ReconciliationEngine $engine): Response {
        $bankFile = $request->files->get('bank_statement');
        $salesFile = $request->files->get('sales_record');
        $caribeFile = $request->files->get('caribe_statement');
        $provincialFile = $request->files->get('provincial_statement');
        
        if (!$bankFile || !$salesFile) {
            $this->addFlash('error', 'Debes subir Banesco y Ventas para realizar la conciliación.');
            return $this->redirectToRoute('app_import');
        }
        
        try {
            $caribePath = $caribeFile ? $caribeFile->getPathname() : null;
            $provincialPath = $provincialFile ? $provincialFile->getPathname() : null;
            $result = $engine->process($bankFile->getPathname(), $salesFile->getPathname(), $caribePath, $provincialPath);
            $this->addFlash('success', 'Conciliación completada! Banesco: ' . $result['stats']['bank_matched'] . ' emp. Ventas: ' . $result['stats']['sales_matched'] . ' emp. Manuales DB: ' . $result['stats']['depositors_matched'] . ' emparejados. Caribe: ' . ($result['stats']['caribe_matched'] ?? 0) . '. Prov: ' . ($result['stats']['provincial_matched'] ?? 0));
            
            // Store paths in session to download later
            $downFiles = [
                'bank' => $result['bankFile'],
                'sales' => $result['salesFile']
            ];
            if (!empty($result['caribeFile'])) {
                $downFiles['caribe'] = $result['caribeFile'];
            }
            if (!empty($result['provincialFile'])) {
                $downFiles['provincial'] = $result['provincialFile'];
            }
            
            $request->getSession()->set('download_files', $downFiles);
            
            return $this->redirectToRoute('app_import_results');
            
        } catch (\Exception $e) {
            $this->addFlash('error', 'Error en el procesamiento: ' . $e->getMessage());
            return $this->redirectToRoute('app_import');
        }
    }
}