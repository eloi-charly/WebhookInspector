<?php

namespace App\Dto;

use App\Entity\CapturedRequest;
use Symfony\Component\Validator\Constraints as Assert;

final class ReplayData
{
    #[Assert\NotNull(message: 'Choisissez une requête source.')]
    public ?CapturedRequest $capturedRequest = null;

    #[Assert\NotBlank(message: 'Choisissez une méthode HTTP.')]
    #[Assert\Choice(
        choices: ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS', 'HEAD'],
        message: 'Cette méthode HTTP n’est pas supportée.',
    )]
    public string $method = 'POST';

    #[Assert\NotBlank(message: 'Indiquez l’URL de destination.')]
    #[Assert\Url(
        message: 'L’URL de destination n’est pas valide.',
        protocols: ['http', 'https'],
        requireTld: false,
    )]
    public string $destinationUrl = '';

    public string $headers = '';

    #[Assert\Length(max: 1048576, maxMessage: 'Le body ne peut pas dépasser 1 Mo.')]
    public string $body = '';
}
