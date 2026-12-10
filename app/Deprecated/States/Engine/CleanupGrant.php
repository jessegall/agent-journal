<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine;

use App\Deprecated\Access\Contracts\EngineGrant;
use App\Deprecated\States\Data\StackTarget;

/**
 * The engine running a periodic listener: its commands may use the one maintenance capability the listener declared.
 *
 * @deprecated
 */
final readonly class CleanupGrant implements EngineGrant
{
    public function __construct(public string $capability) {}

    public function allowsTarget(StackTarget $target): bool
    {
        return false;
    }

    public function allowsCleanup(string $capability): bool
    {
        return $capability === $this->capability;
    }

    public function description(): string
    {
        return "maintenance {$this->capability}";
    }
}
