<?php

namespace App\Repository;

use App\Entity\CapturedRequest;
use App\Entity\Replay;
use App\Enum\ReplayErrorTypeEnum;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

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

    public function remove(Replay $replay, bool $flush = false): void
    {
        $this->getEntityManager()->remove($replay);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function countAll(): int
    {
        return (int) $this->createQueryBuilder('replay')
            ->select('COUNT(replay.id)')
            ->getQuery()
            ->getSingleScalarResult();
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

    public function findLatestForRequest(CapturedRequest $capturedRequest): ?Replay
    {
        return $this->createQueryBuilder('replay')
            ->andWhere('replay.capturedRequest = :capturedRequest')
            ->setParameter('capturedRequest', $capturedRequest->getId(), UuidType::NAME)
            ->orderBy('replay.createdAt', 'DESC')
            ->addOrderBy('replay.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @return array{items: Replay[], total: int}
     */
    public function findPaginated(
        ?CapturedRequest $capturedRequest = null,
        ?string $search = null,
        ?string $method = null,
        ?string $result = null,
        ?\DateTimeImmutable $date = null,
        int $limit = 20,
        int $offset = 0,
    ): array {
        $queryBuilder = $this->createQueryBuilder('replay')
            ->addSelect('captured_request')
            ->leftJoin('replay.capturedRequest', 'captured_request')
            ->orderBy('replay.createdAt', 'DESC')
            ->addOrderBy('replay.id', 'DESC');

        $this->applyFilters($queryBuilder, $capturedRequest, $search, $method, $result, $date);

        $countQueryBuilder = clone $queryBuilder;
        $total = (int) $countQueryBuilder
            ->select('COUNT(replay.id)')
            ->resetDQLPart('orderBy')
            ->getQuery()
            ->getSingleScalarResult();

        $queryBuilder
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        /** @var Replay[] $items */
        $items = $queryBuilder->getQuery()->getResult();

        return [
            'items' => $items,
            'total' => $total,
        ];
    }

    private function applyFilters(
        QueryBuilder $queryBuilder,
        ?CapturedRequest $capturedRequest,
        ?string $search,
        ?string $method,
        ?string $result,
        ?\DateTimeImmutable $date,
    ): void {
        if (null !== $capturedRequest) {
            $queryBuilder
                ->andWhere('replay.capturedRequest = :capturedRequest')
                ->setParameter('capturedRequest', $capturedRequest->getId(), UuidType::NAME);
        }

        if (null !== $method && '' !== $method) {
            $queryBuilder
                ->andWhere('replay.method = :method')
                ->setParameter('method', $method);
        }

        if (null !== $search && '' !== $search) {
            $replayId = $this->extractIdentifierId($search, 'rep');

            if (null !== $replayId) {
                $queryBuilder
                    ->andWhere('replay.id = :replayId')
                    ->setParameter('replayId', $replayId, UuidType::NAME);
            } else {
                $capturedRequestId = $this->extractIdentifierId($search, 'req');

                if (null !== $capturedRequestId) {
                    $queryBuilder
                        ->andWhere('captured_request.id = :capturedRequestId')
                        ->setParameter('capturedRequestId', $capturedRequestId, UuidType::NAME);
                } else {
                    $queryBuilder
                        ->andWhere('replay.destinationUrl LIKE :search')
                        ->setParameter('search', '%'.$search.'%');
                }
            }
        }

        if (null !== $result && '' !== $result) {
            match ($result) {
                'success' => $queryBuilder
                    ->andWhere('replay.error IS NULL')
                    ->andWhere('replay.responseStatus < 400'),
                'http_error' => $queryBuilder
                    ->andWhere('replay.error IS NULL')
                    ->andWhere('replay.responseStatus >= 400'),
                'failed' => $queryBuilder
                    ->andWhere('replay.error IS NOT NULL')
                    ->andWhere('replay.errorType != :ssrfErrorType OR replay.errorType IS NULL')
                    ->setParameter('ssrfErrorType', ReplayErrorTypeEnum::SSRF),
                'ssrf' => $queryBuilder
                    ->andWhere('replay.errorType = :ssrfErrorType')
                    ->setParameter('ssrfErrorType', ReplayErrorTypeEnum::SSRF),
                default => null,
            };
        }

        if (null !== $date) {
            $queryBuilder
                ->andWhere('replay.createdAt >= :dateStart')
                ->andWhere('replay.createdAt < :dateEnd')
                ->setParameter('dateStart', $date->setTime(0, 0))
                ->setParameter('dateEnd', $date->setTime(0, 0)->modify('+1 day'));
        }
    }

    private function extractIdentifierId(string $search, string $prefix): ?Uuid
    {
        $search = trim($search);
        $prefixWithSeparator = $prefix.'_';

        if (!str_starts_with(strtolower($search), $prefixWithSeparator)) {
            return null;
        }

        $identifier = substr($search, \strlen($prefixWithSeparator));

        return Uuid::isValid($identifier) ? Uuid::fromString($identifier) : null;
    }
}
