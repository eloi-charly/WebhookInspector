<?php

namespace App\Dto;

use App\Entity\Endpoint;
use Symfony\Component\Validator\Constraints as Assert;

final class TestRequestData
{
    #[Assert\NotNull(message: 'Choisissez un endpoint.')]
    public ?Endpoint $endpoint = null;

    #[Assert\NotBlank(message: 'Choisissez une méthode HTTP.')]
    #[Assert\Choice(
        choices: ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS', 'HEAD'],
        message: 'Cette méthode HTTP n’est pas supportée.',
    )]
    public string $method = 'POST';

    public string $queryParameters = '';

    public string $headers = "Content-Type: application/json\nX-Event: order.created";

    #[Assert\Length(max: 1048576, maxMessage: 'Le body ne peut pas dépasser 1 Mo.')]
    public string $body = "{\n  \"event\": \"test\"\n}";
}
