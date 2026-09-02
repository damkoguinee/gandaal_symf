<?php

namespace App\Repository;

use App\Entity\ControlAcces;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @extends ServiceEntityRepository<ControlAcces>
 */
class ControlAccesRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ControlAcces::class);
    }

    
    //    public function findOneBySomeField($value): ?ControlAcces
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }


    /**
     * @return array Retourne les données paginées avec info pages
     */
    public function acces($promo, $statut = [], $periode = [], $typeUser = [], $user = null, \DateTime $startDate = null, int $page = 1, int $limit = 50): array
    {
        $qb = $this->createQueryBuilder('c')
                ->leftJoin('c.user', 'u')
                ->andWhere('c.promo = :promo')
                ->setParameter('promo', $promo);

        if ($user !== null) {
            $qb->andWhere('c.user = :user')
            ->setParameter('user', $user);
        }

        if (!empty($statut)) {
            $qb->andWhere('c.statut IN (:statut)')
            ->setParameter('statut', $statut);
        }

        if (!empty($typeUser)) {
            $qb->andWhere('c.typeUser IN (:typeUser)')
            ->setParameter('typeUser', $typeUser);
        }

        if (!empty($periode)) {
            $qb->andWhere('c.periode IN (:periode)')
            ->setParameter('periode', $periode);
        }

        if ($startDate !== null) {
            $startDate->setTime(0, 0, 0);
            $endDate = (clone $startDate)->setTime(23, 59, 59);

            $qb->andWhere('c.dateAcces BETWEEN :startDate AND :endDate')
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate);
        }

        $qb->orderBy('u.prenom', 'ASC')
        ->addOrderBy('u.nom', 'ASC')
        ->addOrderBy('u.matricule', 'ASC')
        ->setFirstResult(($page - 1) * $limit)
        ->setMaxResults($limit);

        $paginator = new Paginator($qb->getQuery());
        $data = iterator_to_array($paginator); // transforme en array

        $nbrePages = ceil($paginator->count() / $limit);

        return [
            'data' => $data,
            'nbrePages' => $nbrePages,
            'pageEncours' => $page,
            'limit' => $limit,
        ];
    }





}
