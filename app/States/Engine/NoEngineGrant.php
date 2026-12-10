<?php

declare(strict_types=1);

namespace App\States\Engine;

use App\Access\Contracts\EngineGrant;
use App\States\Data\StackTarget;

/**
 * The engine between frames and listeners: it may address nothing.
 *
 * @deprecated
 */
final readonly class NoEngineGrant implements EngineGrant
{
    public function allowsTarget(StackTarget $target): bool
    {
        return false;
    }

    public function allowsCleanup(string $capability): bool
    {
        return false;
    }

    public function description(): string
    {
        return 'no grant';
    }
}
