<?php

namespace App\Repository;

use App\Entity\CapturedRequest;
use App\Entity\Replay;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Replay>
 */
class ReplayRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Replay::class);
    }

    public function save(Replay $replay, bool $flush = false): void
    {
        $this->getEntityManager()->persist($replay);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @return Replay[]
     */
    public function findRecentForRequest(CapturedRequest $capturedRequest, int $limit = 5): array
    {
        return $this->findBy(
            ['capturedRequest' => $capturedRequest],
            ['createdAt' => 'DESC', 'id' => 'DESC'],
            $limit,
        );
    }
}
