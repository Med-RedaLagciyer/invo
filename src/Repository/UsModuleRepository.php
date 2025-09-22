<?php

namespace App\Repository;

use App\Entity\UsModule;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UsModule>
 *
 * @method UsModule|null find($id, $lockMode = null, $lockVersion = null)
 * @method UsModule|null findOneBy(array $criteria, array $orderBy = null)
 * @method UsModule[]    findAll()
 * @method UsModule[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class UsModuleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UsModule::class);
    }

    public function add(UsModule $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(UsModule $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
    // public function getModuleBySousModule($sousModule) {
    //     return $this->createQueryBuilder('u')
    //         ->innerJoin('u.sousModules', "sousModule")
    //         ->where('sousModule in (:sousModule)')
    //         ->setParameter('sousModule', $sousModule)
    //         ->orderBy("u.ordre", 'ASC')
    //         ->getQuery()
    //         ->getResult()
    //     ;
    // }
    public function findModuleByUserOperations($user)
    {
        $qb = $this->createQueryBuilder('m')
            ->leftJoin('m.children', 'c')
            ->leftJoin('m.operations', 'mo')
            ->leftJoin('c.operations', 'co')
            ->where('m.active = 1')
            ->andWhere('m.parent IS NULL')
            ->andWhere('(mo IS NOT NULL OR co IS NOT NULL)')
            ->orderBy('m.ordre', 'ASC')
            ->addOrderBy('mo.ordre', 'ASC')
            ->addOrderBy('co.ordre', 'ASC');

        if (!in_array('ROLE_ADMIN', $user->getRoles())) {
            $qb->leftJoin('mo.users', 'u1')
                ->leftJoin('co.users', 'u2')
                ->andWhere('(u1 = :user OR u2 = :user)')
                ->setParameter('user', $user);
        }

        return $qb->getQuery()->getResult();
    }

    public function findSousModuleByUserOperations($user)
    {
        $qb = $this->createQueryBuilder('m')
            ->innerJoin('m.operations', 'o')
            ->where('m.active = 1')
            ->andWhere('m.parent is not NULL')
            ->orderBy('m.ordre', 'ASC')
            ->addOrderBy('o.ordre', 'ASC');

        if (!in_array('ROLE_ADMIN', $user->getRoles())) {
            $qb->innerJoin('o.users', 'u')
                ->andWhere('u = :user')
                ->setParameter('user', $user);
        }

        return $qb->getQuery()->getResult();
        // dd($request);
    }

    public function deactivateAllModules(): void
    {
        $this->createQueryBuilder('m')
            ->update()
            ->set('m.active', ':active')
            ->setParameter('active', false)
            ->getQuery()
            ->execute();
    }

    //    /**
    //     * @return UsModule[] Returns an array of UsModule objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('u')
    //            ->andWhere('u.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('u.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?UsModule
    //    {
    //        return $this->createQueryBuilder('u')
    //            ->andWhere('u.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
