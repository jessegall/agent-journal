<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Enums;

/**
 * The PKCE challenge method an authorization uses.
 */
enum PkceMethod: string
{
    case S256 = 'S256';
}
