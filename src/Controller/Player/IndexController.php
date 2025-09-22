<?php

namespace App\Controller\Player;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/player')]
class IndexController extends AbstractController
{
    #[Route('/', name: 'app_player_index')]
    public function index(): Response
    {
        return $this->render('player/index/index.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }
}
