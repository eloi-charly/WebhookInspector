<?php

namespace App\Entity;

use App\Enum\EndpointAllowedMethodsEnum;
use App\Enum\EndpointStatusEnum;
use App\Repository\EndpointRepository;
use App\Service\UuidGenerator;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: EndpointRepository::class)]
class Endpoint
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(UuidGenerator::class)]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    private ?Uuid $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $expiresAt = null;

    #[ORM\Column(length: 255, enumType: EndpointStatusEnum::class)]
    private ?EndpointStatusEnum $status = null;

    #[ORM\Column(length: 20, enumType: EndpointAllowedMethodsEnum::class, options: ['default' => 'ALL'])]
    private EndpointAllowedMethodsEnum $allowedMethods = EndpointAllowedMethodsEnum::ALL;

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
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

    public function getAllowedMethods(): EndpointAllowedMethodsEnum
    {
        return $this->allowedMethods;
    }

    public function setAllowedMethods(EndpointAllowedMethodsEnum $allowedMethods): static
    {
        $this->allowedMethods = $allowedMethods;

        return $this;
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
