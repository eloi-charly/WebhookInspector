<?php

namespace App\Repository;

use App\Entity\CapturedRequest;
use App\Entity\Endpoint;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<CapturedRequest>
 */
class CapturedRequestRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CapturedRequest::class);
    }

    public function save(CapturedRequest $capturedRequest, bool $flush = false): void
    {
        $this->getEntityManager()->persist($capturedRequest);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(CapturedRequest $capturedRequest, bool $flush = false): void
    {
        $this->getEntityManager()->remove($capturedRequest);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @return CapturedRequest[]
     */
    public function findRecent(int $limit = 10, ?Endpoint $endpoint = null): array
    {
        $queryBuilder = $this->createQueryBuilder('captured_request')
            ->orderBy('captured_request.receivedAt', 'DESC')
            ->addOrderBy('captured_request.id', 'DESC')
            ->setMaxResults($limit);

        if (null !== $endpoint) {
            $queryBuilder
                ->andWhere('captured_request.endpoint = :endpoint')
                ->setParameter('endpoint', $endpoint->getId(), UuidType::NAME);
        }

        /** @var CapturedRequest[] $requests */
        $requests = $queryBuilder->getQuery()->getResult();

        return $requests;
    }

    public function countAll(?Endpoint $endpoint = null): int
    {
        $queryBuilder = $this->createQueryBuilder('captured_request')
            ->select('COUNT(captured_request.id)');

        if (null !== $endpoint) {
            $queryBuilder
                ->andWhere('captured_request.endpoint = :endpoint')
                ->setParameter('endpoint', $endpoint->getId(), UuidType::NAME);
        }

        return (int) $queryBuilder->getQuery()->getSingleScalarResult();
    }

    public function countSince(\DateTimeImmutable $since): int
    {
        return (int) $this->createQueryBuilder('captured_request')
            ->select('COUNT(captured_request.id)')
            ->andWhere('captured_request.receivedAt >= :since')
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countByEndpoint(Endpoint $endpoint): int
    {
        return $this->countAll($endpoint);
    }

    /**
     * @return array{items: CapturedRequest[], total: int}
     */
    public function findPaginated(
        ?Endpoint $endpoint = null,
        ?string $method = null,
        ?string $search = null,
        ?\DateTimeImmutable $date = null,
        int $limit = 20,
        int $offset = 0,
    ): array {
        $queryBuilder = $this->createQueryBuilder('captured_request')
            ->orderBy('captured_request.receivedAt', 'DESC')
            ->addOrderBy('captured_request.id', 'DESC');

        $this->applyFilters($queryBuilder, $endpoint, $method, $search, $date);

        $countQueryBuilder = clone $queryBuilder;
        $total = (int) $countQueryBuilder
            ->select('COUNT(captured_request.id)')
            ->resetDQLPart('orderBy')
            ->getQuery()
            ->getSingleScalarResult();

        $queryBuilder
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        /** @var CapturedRequest[] $items */
        $items = $queryBuilder->getQuery()->getResult();

        return [
            'items' => $items,
            'total' => $total,
        ];
    }

    public function deleteAllByEndpoint(Endpoint $endpoint): int
    {
        return (int) $this->createQueryBuilder('captured_request')
            ->delete()
            ->andWhere('captured_request.endpoint = :endpoint')
            ->setParameter('endpoint', $endpoint->getId(), UuidType::NAME)
            ->getQuery()
            ->execute();
    }

    /**
     * @param list<Uuid> $ids
     */
    public function deleteByIds(array $ids): int
    {
        if ([] === $ids) {
            return 0;
        }

        $requests = $this->findBy(['id' => $ids]);

        foreach ($requests as $request) {
            $this->getEntityManager()->remove($request);
        }

        $this->getEntityManager()->flush();

        return \count($requests);
    }

    private function applyFilters(
        QueryBuilder $queryBuilder,
        ?Endpoint $endpoint,
        ?string $method,
        ?string $search,
        ?\DateTimeImmutable $date,
    ): void {
        if (null !== $endpoint) {
            $queryBuilder
                ->andWhere('captured_request.endpoint = :endpoint')
                ->setParameter('endpoint', $endpoint->getId(), UuidType::NAME);
        }

        if (null !== $method && '' !== $method) {
            $queryBuilder
                ->andWhere('captured_request.method = :method')
                ->setParameter('method', $method);
        }

        if (null !== $search && '' !== $search) {
            $requestId = $this->extractRequestId($search);

            if (null !== $requestId) {
                $queryBuilder
                    ->andWhere('captured_request.id = :requestId')
                    ->setParameter('requestId', $requestId, UuidType::NAME);
            } else {
                $queryBuilder
                    ->andWhere('captured_request.path LIKE :search')
                    ->setParameter('search', '%'.$search.'%');
            }
        }

        if (null !== $date) {
            $queryBuilder
                ->andWhere('captured_request.receivedAt >= :dateStart')
                ->andWhere('captured_request.receivedAt < :dateEnd')
                ->setParameter('dateStart', $date->setTime(0, 0))
                ->setParameter('dateEnd', $date->setTime(0, 0)->modify('+1 day'));
        }
    }

    private function extractRequestId(string $search): ?Uuid
    {
        $search = trim($search);

        if (str_starts_with(strtolower($search), 'req_')) {
            $search = substr($search, 4);
        }

        return Uuid::isValid($search) ? Uuid::fromString($search) : null;
    }
}
