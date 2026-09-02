<?php

namespace App\Repository;

use App\Entity\TranchePaiement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TranchePaiement>
 */
class TranchePaiementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TranchePaiement::class);
    }

    //    /**
    //     * @return TranchePaiement[] Returns an array of TranchePaiement objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('t')
    //            ->andWhere('t.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('t.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?TranchePaiement
    //    {
    //        return $this->createQueryBuilder('t')
    //            ->andWhere('t.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

       /**
     * @return TranchePaiement[] Returns an array of TranchePaiement objects
     */
    public function findTranche($etablissement = null, $promo = null, $cursus = null, $nom = null): array
    {
        $qb = $this->createQueryBuilder('t')
            ->orderBy('t.id', 'ASC');

        if ($etablissement !== null) {
            $qb->andWhere('t.etablissement = :etablissement')
            ->setParameter('etablissement', $etablissement);
        }

        if ($promo !== null) {
            $qb->andWhere('t.promo = :promo')
            ->setParameter('promo', $promo);
        }

        if ($cursus !== null) {
            $qb->andWhere('t.cursus = :cursus')
            ->setParameter('cursus', $cursus);
        }else {
            $qb->andWhere('t.cursus IS NULL');
        }

        if ($nom !== null) {
            $qb->andWhere('t.nom = :nom')
            ->setParameter('nom', $nom);
        }

        return $qb->getQuery()->getResult();
    }

}
