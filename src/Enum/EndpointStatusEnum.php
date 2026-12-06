<?php

namespace App\Enum;

enum EndpointStatusEnum: string
{
    case ACTIVE = 'ACTIVE';
    case DISABLED = 'DISABLED';
    case EXPIRED = 'EXPIRED';
}
