<?php

namespace App\Entity;

use App\Repository\ReplayRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ReplayRepository::class)]
#[ORM\Index(name: 'IDX_REPLAY_CAPTURED_REQUEST', columns: ['captured_request_id'])]
#[ORM\Index(name: 'IDX_REPLAY_CREATED_AT', columns: ['created_at'])]
class Replay
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'replays')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?CapturedRequest $capturedRequest = null;

    #[ORM\Column(length: 16)]
    private ?string $method = null;

    #[ORM\Column(length: 2048)]
    private ?string $destinationUrl = null;

    /**
     * @var array<string, list<string>>
     */
    #[ORM\Column]
    private array $header = [];

    #[ORM\Column(type: Types::TEXT)]
    private string $body = '';

    #[ORM\Column(nullable: true)]
    private ?int $responseStatus = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $responseBody = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $error = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCapturedRequest(): ?CapturedRequest
    {
        return $this->capturedRequest;
    }

    public function setCapturedRequest(?CapturedRequest $capturedRequest): static
    {
        $this->capturedRequest = $capturedRequest;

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

    public function getDestinationUrl(): ?string
    {
        return $this->destinationUrl;
    }

    public function setDestinationUrl(string $destinationUrl): static
    {
        $this->destinationUrl = $destinationUrl;

        return $this;
    }

    /**
     * @return array<string, list<string>>
     */
    public function getHeader(): array
    {
        return $this->header;
    }

    /**
     * @param array<string, list<string>> $header
     */
    public function setHeader(array $header): static
    {
        $this->header = $header;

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

    public function getResponseStatus(): ?int
    {
        return $this->responseStatus;
    }

    public function setResponseStatus(?int $responseStatus): static
    {
        $this->responseStatus = $responseStatus;

        return $this;
    }

    public function getResponseBody(): ?string
    {
        return $this->responseBody;
    }

    public function setResponseBody(?string $responseBody): static
    {
        $this->responseBody = $responseBody;

        return $this;
    }

    public function getError(): ?string
    {
        return $this->error;
    }

    public function setError(?string $error): static
    {
        $this->error = $error;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function isSuccessful(): bool
    {
        return null === $this->error
            && null !== $this->responseStatus
            && $this->responseStatus < 400;
    }
}
