<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\UsModule;
use App\Entity\UsSousModule;
use App\Controller\ApiController;
use Doctrine\Persistence\ManagerRegistry;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;


class IndexController extends AbstractController
{
    private $em;
    private $api;
    public function __construct(private Security $security, ManagerRegistry $doctrine, ApiController $api)
    {
        $this->security = $security;
        $this->em = $doctrine->getManager();
        $this->api = $api;
    }
    #[Route('/dat', name: 'app_dat', options: ['expose' => true])]
    public function dat(Request $request, ManagerRegistry $doctrine): Response
    {
        $datFilePath = 'C:\Users\Ruddy\Downloads\backupdata.dat';
        if (!file_exists($datFilePath)) {
            return new Response('The .dat file does not exist.', 404);
        }
        $fileContents = file($datFilePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        dd($fileContents);

        if ($fileContents === false) {
            return new Response('Failed to read the .dat file.', 500);
        }

        $parsedData = [];
        foreach ($fileContents as $line) {
            $parsedData[] = explode("\t", $line); // Adjust delimiter as needed
        }

        // Create Excel spreadsheet
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Write data to Excel
        foreach ($parsedData as $rowIndex => $rowData) {
            foreach ($rowData as $colIndex => $value) {
                $sheet->setCellValueByColumnAndRow($colIndex + 1, $rowIndex + 1, $value);
            }
        }

        // Save the Excel file to a temporary location
        $tempFilePath = tempnam(sys_get_temp_dir(), 'dat_to_excel') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempFilePath);

        // Stream the file as a response
        return new StreamedResponse(function () use ($tempFilePath) {
            readfile($tempFilePath);
            unlink($tempFilePath); // Cleanup temporary file
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment;filename="data.xlsx"',
        ]);
    }
    #[Route('/', name: 'app_home', options: ['expose' => true])]
    public function home(Request $request, ManagerRegistry $doctrine): Response
    {
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_login');
        } elseif (in_array('ROLE_MANAGER', $this->getUser()->getRoles()) || in_array('ROLE_ADMIN', $this->getUser()->getRoles())) {
            return $this->redirectToRoute('app_redirect');
        } elseif (in_array('ROLE_USER', $this->getUser()->getRoles())) {
            dd("hello user");
            // return $this->redirectToRoute('app_etudiant_rdv_listing');
        }

        return $this->render('errors/access_denied.html.twig');
    }

    #[Route('/redirect', name: 'app_redirect', options: ['expose' => true])]

    public function redirectsite(Request $request): Response
    {
        $modules = $this->em->getRepository(UsModule::class)->findModuleByUserOperations($this->getUser());
        $sousModules = $this->em->getRepository(UsModule::class)->findSousModuleByUserOperations($this->getUser());

        $data = [];
        foreach ($modules as $module) {
            $sousModuleArray = [];
            foreach ($sousModules as $sousModule) {
                if ($sousModule->getParent()->getId() == $module->getId()) {
                    array_push($sousModuleArray, $sousModule);
                }
            }
            array_push($data, [
                'module' => $module,
                'sousModule' => $sousModuleArray
            ]);
        }
        $request->getSession()->set('modules', $data);
        if (count($sousModules) < 1) {
            return $this->render('errors/no_privilege.html.twig');
        }

        return $this->redirectToRoute($sousModules[0] ? $sousModules[0]->getLink() : $modules[0]->getLink());
    }
}
