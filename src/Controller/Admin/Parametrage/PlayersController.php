<?php

namespace App\Controller\Admin\Parametrage;

use DateTime;
use Mpdf\Mpdf;
use App\Entity\Act;
use App\Entity\User;
use App\Entity\Players;
use App\Entity\UsModule;
use App\Entity\Rendezvous;
use App\Entity\TAdmission;
use App\Entity\UsOperation;
use App\Entity\TInscription;
use App\Entity\UsSousModule;
use App\Controller\ApiController;
use App\Service\UserActions;
use Doctrine\Persistence\ManagerRegistry;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

#[Route('/admin/parametrage/players')]
class PlayersController extends AbstractController
{
    private $em;
    private $api;
    private $userAction;
    public function __construct(ManagerRegistry $doctrine, ApiController $api, UserActions $userAction)
    {
        $this->em = $doctrine->getManager();
        $this->api = $api;
        $this->userAction = $userAction;
    }

    #[Route('/', name: 'app_admin_parametrage_players')]
    public function index(Request $request): Response
    {
        $operations = $this->api->check($this->getUser(), 'app_admin_parametrage_players', $this->em, $request);
        // dd($operations);
        if (!is_array($operations)) {
            return $this->redirectToRoute('app_home');
        } elseif (count($operations) == 0) {
            return $this->render('errors/access_denied.html.twig',);
        }

        $modules = $this->em->getRepository(UsModule::class)->findModuleByUserOperations($this->getUser());
        $sousModules = $this->em->getRepository(UsModule::class)->findSousModuleByUserOperations($this->getUser());
        $dataModules = [];
        foreach ($modules as $module) {
            $sousModuleArray = [];
            foreach ($sousModules as $sousModule) {
                if ($sousModule->getParent()->getId() == $module->getId()) {
                    array_push($sousModuleArray, $sousModule);
                }
            }
            array_push($dataModules, [
                'module' => $module,
                'sousModule' => $sousModuleArray
            ]);
        }

        return $this->render('admin/parametrage/players/index.html.twig', [
            'operations' => $operations,
            'modules' => $dataModules,
        ]);
    }

    #[Route('/list', name: 'app_admin_parametrage_players_list', options: ['expose' => true])]
    public function app_admin_parametrage_players_list(Request $request): Response
    {
        $draw = $request->query->get('draw');
        $start = $request->query->get('start') ?? 0;
        $length = $request->query->get('length') ?? 10;
        $search = $request->query->all('search')["value"];
        $orderDir = null;
        $orderDir = null;
        if (!empty($request->query->all('order'))) {
            $orderColumnIndex = $request->query->all('order')[0]['column'];
            $orderColumn = $request->query->all("columns")[$orderColumnIndex]['name'];
            $orderDir = $request->query->all('order')[0]['dir'] ?? 'asc';
        }

        $queryBuilder = $this->em->createQueryBuilder()
            ->select('p.id, p.nom, p.prenom, p.age, g.designation as genreDesig,u.email, pos.designation as posDesig, p.valider')
            ->from(Players::class, 'p')
            ->leftJoin('p.genre', 'g')
            ->leftJoin('p.user', 'u')
            ->leftJoin('p.position', 'pos')
            // ->andWhere('u.roles NOT LIKE :role')
            // ->setParameter('role', '%ROLE_PLAYER%')
            ;
        if (!empty($search)) {
            $queryBuilder->andWhere('(p.nom LIKE :search OR p.prenom LIKE :search OR p.age LIKE :search)')
                ->setParameter('search', "%$search%");
        }

        $filteredRecords = count($queryBuilder->getQuery()->getResult());

        // Paginate results
        $queryBuilder->setFirstResult($start)
            ->setMaxResults($length);

        $results = $queryBuilder->getQuery()->getResult();
        // dd($results);
        // foreach ($results as &$result) {
        //     if (is_string($result['roles'])) {
        //         $result['roles'] = explode(',', trim($result['roles'], '{}'));
        //     }
        // }
        // dd($results);
        $totalRecords = $this->em->createQueryBuilder()
            ->select('COUNT(p.id)')
            ->from(Players::class, 'p')
            // ->andWhere('u.roles NOT LIKE :role')
            // ->setParameter('role', '%ROLE_PLAYER%')
            ->getQuery()
            ->getSingleScalarResult();

        return new JsonResponse([
            'draw' => $draw,
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data' => $results,
        ]);
    }

    #[Route('/valider/{player}', name: 'app_parametrage_players_toggle_valide', options: ['expose' => true])]
    public function app_parametrage_players_toggle_valide(Players $player): Response
    {
        $user = $player->getUser();

        $player->setValider(!$player->isValider());
        $user->setEnable(!$user->isEnable());

        $this->em->flush();
        return new JsonResponse(1);
    }

    #[Route('/details', name: 'app_parametrage_players_details', options: ['expose' => true])]
    public function app_parametrage_players_details(Request $request): Response
    {
        $idPlayer = $request->get('idPlayer');

        if (!$idPlayer) {
            return new JsonResponse(['error' => 'ID de joueur(se) manquant.'], 400);
        }

        try {
            $player = $this->em->getRepository(Players::class)->find($idPlayer);

            if (!$player) {
                return new JsonResponse(['error' => 'Joueur(se) introuvable.'], 404);
            }

            $actions = $this->userAction->getActions($this->getUser(), 'app_admin_parametrage_players', $request);

            $detailPlayerButtons = $this->render("admin/parametrage/players/pages/buttons.html.twig", [
                'player' => $player,
                'actions' => $actions,
            ])->getContent();

            $detailPlayer = $this->render("admin/parametrage/players/pages/details.html.twig", [
                'player' => $player,
            ])->getContent();

            return new JsonResponse([
                'detailPlayer' => $detailPlayer,
                'detailPlayerButtons' => $detailPlayerButtons,
            ], 200);

        } catch (\Throwable $e) {
            return new JsonResponse([
                'error' => 'Erreur lors de la récupération des détails de la commande.',
                'details' => $e->getMessage(),
            ], 500);
        }
    }
}
