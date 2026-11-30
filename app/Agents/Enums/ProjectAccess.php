<?php

declare(strict_types=1);

namespace App\Agents\Enums;

/**
 * How far an agent's grant to a project reaches; no grant at all means the project is off for it.
 */
enum ProjectAccess: string
{
    case ReadOnly = 'read_only';
    case Writable = 'writable';

    public function permitsWrites(): bool
    {
        return $this === self::Writable;
    }
}
