<?php

namespace App\Service;

use App\Entity\UsOperation;
use Doctrine\ORM\EntityManagerInterface;

class UserActions
{
    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    public function getActions($user, $route, $request)
    {
        if(!$request->getSession()->get("modules")){
            die("session end!");
        }


        if(in_array('ROLE_ADMIN',$user->getRoles())){
            $actions = $this->entityManager->getRepository(UsOperation::class)->findAllBySousModule($route);
            return $actions;
        }

        $actions = $this->entityManager->getRepository(UsOperation::class)->getOperationByLinkModule($user, $route);
        return $actions;
    }

    // public function getModalOperations($user, $route, $request)
    // {
    //     if(!$request->getSession()->get("modules")){
    //         die("session end!");
    //     }


    //     if(in_array('ROLE_ADMIN',$user->getRoles())){
    //         $actions = $this->entityManager->getRepository(PAction::class)->findModalActionsByUserAndRouteName($route);
    //         return $actions;
    //     }

    //     $dossier = $request->getSession()->get('dossier');

    //     $actions = $this->entityManager->getRepository(PAction::class)->findModalActionsByUserAndRouteName($route, $user, $dossier);
    //     return $actions;
    // }
}
