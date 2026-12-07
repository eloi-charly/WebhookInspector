<?php

namespace App\Repository;

use App\Entity\Endpoint;
use App\Enum\EndpointStatusEnum;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Endpoint>
 */
class EndpointRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Endpoint::class);
    }

    public function save(Endpoint $endpoint, bool $flush = false): void
    {
        $this->getEntityManager()->persist($endpoint);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function countActive(?\DateTimeImmutable $now = null): int
    {
        $now ??= new \DateTimeImmutable();

        return (int) $this->createQueryBuilder('endpoint')
            ->select('COUNT(endpoint.id)')
            ->andWhere('endpoint.status = :active')
            ->andWhere('endpoint.expiresAt IS NULL OR endpoint.expiresAt > :now')
            ->setParameter('active', EndpointStatusEnum::ACTIVE)
            ->setParameter('now', $now)
            ->getQuery()
            ->getSingleScalarResult();
    }

    //    /**
    //     * @return Endpoint[] Returns an array of Endpoint objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('e')
    //            ->andWhere('e.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('e.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Endpoint
    //    {
    //        return $this->createQueryBuilder('e')
    //            ->andWhere('e.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
