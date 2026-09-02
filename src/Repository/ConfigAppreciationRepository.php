<?php

namespace App\Repository;

use App\Entity\ConfigAppreciation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ConfigAppreciation>
 */
class ConfigAppreciationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ConfigAppreciation::class);
    }

    //    /**
    //     * @return ConfigAppreciation[] Returns an array of ConfigAppreciation objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('c.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?ConfigAppreciation
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

    // src/Repository/ConfigAppreciationRepository.php

    public function findAllOrderedByCursusAndMin($cursus = null): array
    {
        $qb = $this->createQueryBuilder('c')
            ->join('c.cursus', 'cu')
            ->addSelect('cu')
            ->orderBy('cu.nom', 'ASC')
            ->addOrderBy('c.min', 'ASC');

        if ($cursus !== null) {
            $qb->andWhere('c.cursus = :cursus')
            ->setParameter('cursus', $cursus);
        }

        return $qb->getQuery()->getResult();
    }


}
