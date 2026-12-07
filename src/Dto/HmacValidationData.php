<?php

namespace App\Dto;

use App\Entity\CapturedRequest;
use App\Entity\HmacConfiguration;
use Symfony\Component\Validator\Constraints as Assert;

final class HmacValidationData
{
    #[Assert\NotNull(message: 'Choisissez une requête capturée.')]
    public ?CapturedRequest $capturedRequest = null;

    #[Assert\NotNull(message: 'Choisissez une configuration HMAC.')]
    public ?HmacConfiguration $hmacConfiguration = null;
}
