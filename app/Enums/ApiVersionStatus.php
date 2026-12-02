<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Lifecycle stage of an API version, sent in the X-Api-Version-Status header.
 */
enum ApiVersionStatus: string
{
    case Active = 'active';
    case Deprecated = 'deprecated';
    case Sunset = 'sunset';
}
