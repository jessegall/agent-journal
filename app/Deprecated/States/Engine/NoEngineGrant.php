<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine;

use App\Deprecated\Access\Contracts\EngineGrant;
use App\Deprecated\States\Data\StackTarget;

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
