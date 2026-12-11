<?php

namespace App\Entity;

use App\Enum\EndpointAllowedMethodsEnum;
use App\Enum\EndpointStatusEnum;
use App\Repository\EndpointRepository;
use App\Service\UuidGenerator;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: EndpointRepository::class)]
class Endpoint
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(UuidGenerator::class)]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    // @phpstan-ignore property.unusedType (Doctrine assigns the identifier via reflection.)
    private ?Uuid $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private ?string $name = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $expiresAt = null;

    #[ORM\Column(length: 255, enumType: EndpointStatusEnum::class)]
    private ?EndpointStatusEnum $status = null;

    #[ORM\Column(length: 20, enumType: EndpointAllowedMethodsEnum::class, options: ['default' => 'ALL'])]
    private EndpointAllowedMethodsEnum $allowedMethods = EndpointAllowedMethodsEnum::ALL;

    /**
     * @var Collection<int, CapturedRequest>
     */
    #[ORM\OneToMany(
        mappedBy: 'endpoint',
        targetEntity: CapturedRequest::class,
        cascade: ['remove'],
        orphanRemoval: true,
        fetch: 'EXTRA_LAZY',
    )]
    #[ORM\OrderBy(['receivedAt' => 'DESC', 'id' => 'DESC'])]
    private Collection $capturedRequests;

    /**
     * @var Collection<int, HmacConfiguration>
     */
    #[ORM\OneToMany(
        mappedBy: 'endpoint',
        targetEntity: HmacConfiguration::class,
        cascade: ['remove'],
        orphanRemoval: true,
        fetch: 'EXTRA_LAZY',
    )]
    #[ORM\OrderBy(['name' => 'ASC'])]
    private Collection $hmacConfigurations;

    public function __construct()
    {
        $this->capturedRequests = new ArrayCollection();
        $this->hmacConfigurations = new ArrayCollection();
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): static
    {
        $this->name = $name;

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

    public function getExpiresAt(): ?\DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(?\DateTimeImmutable $expiresAt): static
    {
        $this->expiresAt = $expiresAt;

        return $this;
    }

    public function getStatus(): ?EndpointStatusEnum
    {
        return $this->status;
    }

    public function setStatus(EndpointStatusEnum $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function toggleStatus(): static
    {
        if (EndpointStatusEnum::ACTIVE === $this->status) {
            $this->status = EndpointStatusEnum::DISABLED;
        } elseif (EndpointStatusEnum::DISABLED === $this->status) {
            $this->status = EndpointStatusEnum::ACTIVE;
        }

        return $this;
    }

    public function getAllowedMethods(): EndpointAllowedMethodsEnum
    {
        return $this->allowedMethods;
    }

    public function setAllowedMethods(EndpointAllowedMethodsEnum $allowedMethods): static
    {
        $this->allowedMethods = $allowedMethods;

        return $this;
    }

    /**
     * @return Collection<int, CapturedRequest>
     */
    public function getCapturedRequests(): Collection
    {
        return $this->capturedRequests;
    }

    public function addCapturedRequest(CapturedRequest $capturedRequest): static
    {
        if (!$this->capturedRequests->contains($capturedRequest)) {
            $this->capturedRequests->add($capturedRequest);
            $capturedRequest->setEndpoint($this);
        }

        return $this;
    }

    public function removeCapturedRequest(CapturedRequest $capturedRequest): static
    {
        if ($this->capturedRequests->removeElement($capturedRequest)) {
            // Set the owning side to null (unless already changed).
            if ($capturedRequest->getEndpoint() === $this) {
                $capturedRequest->setEndpoint(null);
            }
        }

        return $this;
    }

    public function getRequestCount(): int
    {
        return $this->capturedRequests->count();
    }

    /**
     * @return Collection<int, HmacConfiguration>
     */
    public function getHmacConfigurations(): Collection
    {
        return $this->hmacConfigurations;
    }

    public function addHmacConfiguration(HmacConfiguration $hmacConfiguration): static
    {
        if (!$this->hmacConfigurations->contains($hmacConfiguration)) {
            $this->hmacConfigurations->add($hmacConfiguration);
            $hmacConfiguration->setEndpoint($this);
        }

        return $this;
    }

    public function removeHmacConfiguration(HmacConfiguration $hmacConfiguration): static
    {
        if ($this->hmacConfigurations->removeElement($hmacConfiguration)) {
            if ($hmacConfiguration->getEndpoint() === $this) {
                $hmacConfiguration->setEndpoint(null);
            }
        }

        return $this;
    }

    public function getHmacConfigurationCount(): int
    {
        return $this->hmacConfigurations->count();
    }

    public function isExpired(): bool
    {
        return null !== $this->expiresAt && $this->expiresAt <= new \DateTimeImmutable();
    }

    public function getEffectiveStatus(): EndpointStatusEnum
    {
        if ($this->isExpired()) {
            return EndpointStatusEnum::EXPIRED;
        }

        return $this->status ?? EndpointStatusEnum::EXPIRED;
    }
}
