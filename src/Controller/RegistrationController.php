<?php

namespace App\Controller;

use App\Entity\Genres;
use App\Entity\NiveauJeu;
use App\Entity\Players;
use App\Entity\Positions;
use DateTime;
use App\Entity\User;
use App\Form\RegistrationFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
    public function register(Request $request, UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager): Response
    {
        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // encode the plain password
            $user->setPassword(
                $userPasswordHasher->hashPassword(
                    $user,
                    $form->get('plainPassword')->getData()
                )
            );

            $entityManager->persist($user);
            $entityManager->flush();

            // do anything else you need here, like send an email

            return $this->redirectToRoute('app_login');
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }
    #[Route('/register/new', name: 'app_register_new', options: ['expose' => true])]
    public function new(Request $request, UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager): Response
    {
        // dd(
        //     $request->get('email'),
        //     $request->get('password'),
        //     $request->get('confirm_password'),
        //     $request->get('nom'),
        //     $request->get('prenom'),
        //     $request->get('Genre'),
        //     $request->get('cin'),
        //     $request->get('dateNaissance'),
        //     $request->get('tel'),
        //     $request->get('adresse'),
        //     $request->get('position'),
        //     $request->get('niveauJeu'),
        //     $request->files->get('files')
        // );

        $email          = $request->get('email');
        $password       = $request->get('password');
        $confirmPass    = $request->get('confirm_password');
        $nom            = $request->get('nom');
        $prenom         = $request->get('prenom');
        $genreId          = $request->get('Genre');
        $cin            = $request->get('cin');
        $dateNaissance  = $request->get('dateNaissance');
        $tel            = $request->get('tel');
        $adresse        = $request->get('adresse');
        $positionId       = $request->get('position');
        $niveauJeuId      = $request->get('niveauJeu');
        $files          = $request->files->get('files');

        if (
            !$email ||
            !$password ||
            !$confirmPass ||
            !$nom ||
            !$prenom ||
            !$genreId ||
            !$cin ||
            !$dateNaissance ||
            !$tel ||
            !$adresse ||
            !$positionId ||
            !$niveauJeuId ||
            count($files) === 0
        ) {
            return new JsonResponse('Merci de remplir tous les champs', 400);
        }

        if ($password != $confirmPass) {
            return new JsonResponse('Les mots de passe ne correspondent pas', 500);
        }

        $niveauJeu = $entityManager->getRepository(NiveauJeu::class)->find($niveauJeuId);
        $genre = $entityManager->getRepository(Genres::class)->find($genreId);
        $position = $entityManager->getRepository(Positions::class)->find($positionId);

        if (!$niveauJeu) {
            return new JsonResponse('Niveau de jeu introuvable.', 500);
        }
        if (!$genre) {
            return new JsonResponse('Genre introuvable.', 500);
        }
        if (!$position) {
            return new JsonResponse('Position introuvable.', 500);
        }

        $userExist = $entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
        if ($userExist) {
            return new JsonResponse('Email déja exist', 500);
        }

        $user = new User();
        $user->setUsername($email);
        $user->setEmail($email);
        $user->setPrenom($prenom);
        $user->setNom($nom);
        $user->setRoles(['ROLE_USER', 'ROLE_PLAYER']);
        $user->setPassword($userPasswordHasher->hashPassword(
            $user,
            $password
        ));
        $user->setEnable(false);
        $user->setCreated(new DateTime('now'));
        $entityManager->persist($user);

        $player = new Players();
        $player->setUser($user);
        $player->setNiveauJeu($niveauJeu);
        $player->setGenre($genre);
        $player->setPosition($position);
        $player->setPrenom($prenom);
        $player->setNom($nom);

        $dateNaissanceObj = new \DateTime($dateNaissance);

        // Calculate age
        $today = new \DateTime();
        $age = $today->diff($dateNaissanceObj)->y;

        $player->setAge($age);
        $player->setDateNaissance($dateNaissanceObj);
        $player->setCin($cin);
        $player->setAdresse($adresse);
        $player->setTel($tel);
        $player->setCreated(new DateTime('now'));
        $player->setEnabled(False);
        $entityManager->persist($player);

        $entityManager->flush();
        return new JsonResponse("Votre demande d’inscription est actuellement en cours d’examen par l’administration de BE ACTIVE FOOTBALL. Vous serez notifié(e) une fois que votre compte aura été activé.");
    }
}
