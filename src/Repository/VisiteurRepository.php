<?php

namespace App\Repository;

use App\Entity\Visiteur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Visiteur>
 */
class VisiteurRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Visiteur::class);
    }

       /**
         * @return Visiteur[] Returns an array of Visiteur objects
         */
        public function findVisiteur($etablissement, \DateTime $startDate, \DateTime $endDate): array
        {
            // Définir le début et la fin de journée
            $startDate->setTime(0, 0, 0);
            $endDate->setTime(23, 59, 59);

            return $this->createQueryBuilder('v')
                ->andWhere('v.etablissement = :etablissement')
                ->andWhere('v.dateSaisie >= :startDate')
                ->andWhere('v.dateSaisie <= :endDate')
                ->setParameter('etablissement', $etablissement)
                ->setParameter('startDate', $startDate)
                ->setParameter('endDate', $endDate)
                ->orderBy('v.id', 'ASC')
                ->getQuery()
                ->getResult();
        }


    
}
