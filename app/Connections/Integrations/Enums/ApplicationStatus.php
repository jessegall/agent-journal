<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Enums;

/**
 * Where the journal's registered application at one provider instance stands.
 */
enum ApplicationStatus: string
{
    case Pending = 'pending';
    case Registered = 'registered';
    case Retiring = 'retiring';
}
