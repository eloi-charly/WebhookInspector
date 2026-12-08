<?php

namespace App\Entity;

use App\Repository\CapturedRequestRepository;
use App\Service\UuidGenerator;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: CapturedRequestRepository::class)]
#[ORM\Index(name: 'IDX_CAPTURED_REQUEST_ENDPOINT', columns: ['endpoint_id'])]
#[ORM\Index(name: 'IDX_CAPTURED_REQUEST_RECEIVED_AT', columns: ['received_at'])]
class CapturedRequest
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(UuidGenerator::class)]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    // @phpstan-ignore property.unusedType (Doctrine assigns the identifier via reflection.)
    private ?Uuid $id = null;

    #[ORM\ManyToOne(inversedBy: 'capturedRequests')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Endpoint $endpoint = null;

    #[ORM\Column(length: 16)]
    private ?string $method = null;

    #[ORM\Column(length: 2048)]
    private ?string $path = null;

    /**
     * @var array<string, array<int, string|null>>
     */
    #[ORM\Column]
    private array $header = [];

    /**
     * @var array<string, mixed>
     */
    #[ORM\Column]
    private array $queryParameters = [];

    #[ORM\Column(length: 45, nullable: true)]
    private ?string $ipAddress = null;

    #[ORM\Column(length: 1024, nullable: true)]
    private ?string $userAgent = null;

    #[ORM\Column(type: Types::TEXT)]
    private string $body = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $contentType = null;

    #[ORM\Column]
    private int $bodySize = 0;

    #[ORM\Column]
    private int $responseStatus = 200;

    #[ORM\Column]
    private ?\DateTimeImmutable $receivedAt = null;

    /**
     * @var Collection<int, Replay>
     */
    #[ORM\OneToMany(
        mappedBy: 'capturedRequest',
        targetEntity: Replay::class,
        cascade: ['remove'],
        orphanRemoval: true,
        fetch: 'EXTRA_LAZY',
    )]
    #[ORM\OrderBy(['createdAt' => 'DESC', 'id' => 'DESC'])]
    private Collection $replays;

    public function __construct()
    {
        $this->replays = new ArrayCollection();
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getIdentifier(): string
    {
        return 'req_'.($this->id?->toRfc4122() ?? '');
    }

    public function getEndpoint(): ?Endpoint
    {
        return $this->endpoint;
    }

    public function setEndpoint(?Endpoint $endpoint): static
    {
        $this->endpoint = $endpoint;

        return $this;
    }

    public function getMethod(): ?string
    {
        return $this->method;
    }

    public function setMethod(string $method): static
    {
        $this->method = $method;

        return $this;
    }

    public function getPath(): ?string
    {
        return $this->path;
    }

    public function setPath(string $path): static
    {
        $this->path = $path;

        return $this;
    }

    /**
     * @return array<string, array<int, string|null>>
     */
    public function getHeader(): array
    {
        return $this->header;
    }

    /**
     * @param array<string, array<int, string|null>> $header
     */
    public function setHeader(array $header): static
    {
        $this->header = $header;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getQueryParameters(): array
    {
        return $this->queryParameters;
    }

    /**
     * @param array<string, mixed> $queryParameters
     */
    public function setQueryParameters(array $queryParameters): static
    {
        $this->queryParameters = $queryParameters;

        return $this;
    }

    public function getIpAddress(): ?string
    {
        return $this->ipAddress;
    }

    public function setIpAddress(?string $ipAddress): static
    {
        $this->ipAddress = $ipAddress;

        return $this;
    }

    public function getUserAgent(): ?string
    {
        return $this->userAgent;
    }

    public function setUserAgent(?string $userAgent): static
    {
        $this->userAgent = $userAgent;

        return $this;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function setBody(string $body): static
    {
        $this->body = $body;

        return $this;
    }

    public function getContentType(): ?string
    {
        return $this->contentType;
    }

    public function setContentType(?string $contentType): static
    {
        $this->contentType = $contentType;

        return $this;
    }

    public function getBodySize(): int
    {
        return $this->bodySize;
    }

    public function setBodySize(int $bodySize): static
    {
        $this->bodySize = $bodySize;

        return $this;
    }

    public function getResponseStatus(): int
    {
        return $this->responseStatus;
    }

    public function setResponseStatus(int $responseStatus): static
    {
        $this->responseStatus = $responseStatus;

        return $this;
    }

    public function getReceivedAt(): ?\DateTimeImmutable
    {
        return $this->receivedAt;
    }

    public function setReceivedAt(\DateTimeImmutable $receivedAt): static
    {
        $this->receivedAt = $receivedAt;

        return $this;
    }

    /**
     * @return Collection<int, Replay>
     */
    public function getReplays(): Collection
    {
        return $this->replays;
    }

    public function addReplay(Replay $replay): static
    {
        if (!$this->replays->contains($replay)) {
            $this->replays->add($replay);
            $replay->setCapturedRequest($this);
        }

        return $this;
    }

    public function removeReplay(Replay $replay): static
    {
        $this->replays->removeElement($replay);

        return $this;
    }

    public function getReplayCount(): int
    {
        return $this->replays->count();
    }
}
