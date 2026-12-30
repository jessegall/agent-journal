<?php

declare(strict_types=1);

namespace App\Engine\States\Contracts;

use App\Engine\Options\Option;
use App\Engine\States\Dto\ToolCaller;

/**
 * Finds the run an actor uses its tools in.
 */
interface ToolCallerReader
{
    /**
     * The run the actor has open now; none while it has none.
     *
     * @param  string  $actorId
     * @return Option<ToolCaller>
     */
    public function callerOf(string $actorId): Option;

    /**
     * Whether a native child of the actor works now.
     */
    public function hasNativeAtWork(string $actorId): bool;
}
