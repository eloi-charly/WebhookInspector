<?php

namespace App\Enum;

enum BodyFormatEnum: string
{
    case EMPTY = 'empty';
    case JSON = 'json';
    case XML = 'xml';
    case FORM = 'form';
    case TEXT = 'text';
    case INVALID = 'invalid';
    case BINARY = 'binary';
}
