<?php

namespace App\Entity;

use App\Enum\HmacAlgorithmEnum;
use App\Enum\HmacEncodingEnum;
use App\Repository\HmacConfigurationRepository;
use App\Service\UuidGenerator;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: HmacConfigurationRepository::class)]
#[ORM\Index(name: 'IDX_HMAC_CONFIGURATION_ENDPOINT', columns: ['endpoint_id'])]
class HmacConfiguration
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(UuidGenerator::class)]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    // @phpstan-ignore property.unusedType (Doctrine assigns the identifier via reflection.)
    private ?Uuid $id = null;

    #[ORM\ManyToOne(inversedBy: 'hmacConfigurations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    private ?Endpoint $endpoint = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 16, enumType: HmacAlgorithmEnum::class)]
    private HmacAlgorithmEnum $algorithm = HmacAlgorithmEnum::SHA256;

    #[ORM\Column(length: 16, enumType: HmacEncodingEnum::class)]
    private HmacEncodingEnum $encoding = HmacEncodingEnum::BASE64;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    #[Assert\Regex(
        pattern: '/^[A-Za-z0-9!#$%&\'*+.^_`|~-]+$/',
        message: 'Le nom de l’en-tête ne peut contenir que des caractères autorisés dans un nom d’en-tête HTTP.',
    )]
    private ?string $signatureHeader = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $prefix = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $encryptedSecret = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    public function getId(): ?Uuid
    {
        return $this->id;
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

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getAlgorithm(): HmacAlgorithmEnum
    {
        return $this->algorithm;
    }

    public function setAlgorithm(HmacAlgorithmEnum $algorithm): static
    {
        $this->algorithm = $algorithm;

        return $this;
    }

    public function getEncoding(): HmacEncodingEnum
    {
        return $this->encoding;
    }

    public function setEncoding(HmacEncodingEnum $encoding): static
    {
        $this->encoding = $encoding;

        return $this;
    }

    public function getSignatureHeader(): ?string
    {
        return $this->signatureHeader;
    }

    public function setSignatureHeader(string $signatureHeader): static
    {
        $this->signatureHeader = $signatureHeader;

        return $this;
    }

    public function getPrefix(): ?string
    {
        return $this->prefix;
    }

    public function setPrefix(?string $prefix): static
    {
        $this->prefix = $prefix;

        return $this;
    }

    public function getEncryptedSecret(): ?string
    {
        return $this->encryptedSecret;
    }

    public function setEncryptedSecret(string $encryptedSecret): static
    {
        $this->encryptedSecret = $encryptedSecret;

        return $this;
    }

    public function hasSecret(): bool
    {
        return null !== $this->encryptedSecret && '' !== $this->encryptedSecret;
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

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }
}
