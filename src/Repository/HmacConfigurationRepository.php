<?php

namespace App\Repository;

use App\Entity\Endpoint;
use App\Entity\HmacConfiguration;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Types\UuidType;

/**
 * @extends ServiceEntityRepository<HmacConfiguration>
 */
class HmacConfigurationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, HmacConfiguration::class);
    }

    public function save(HmacConfiguration $configuration, bool $flush = false): void
    {
        $this->getEntityManager()->persist($configuration);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(HmacConfiguration $configuration, bool $flush = false): void
    {
        $this->getEntityManager()->remove($configuration);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @return HmacConfiguration[]
     */
    public function findForIndex(?Endpoint $endpoint = null): array
    {
        $queryBuilder = $this->createQueryBuilder('hmac')
            ->addSelect('endpoint')
            ->innerJoin('hmac.endpoint', 'endpoint')
            ->orderBy('endpoint.name', 'ASC')
            ->addOrderBy('hmac.name', 'ASC');

        if (null !== $endpoint) {
            $queryBuilder
                ->andWhere('hmac.endpoint = :endpoint')
                ->setParameter('endpoint', $endpoint->getId(), UuidType::NAME);
        }

        /** @var HmacConfiguration[] $configurations */
        $configurations = $queryBuilder->getQuery()->getResult();

        return $configurations;
    }

    /**
     * @return HmacConfiguration[]
     */
    public function findByEndpoint(Endpoint $endpoint): array
    {
        return $this->findBy(['endpoint' => $endpoint], ['name' => 'ASC']);
    }
}
