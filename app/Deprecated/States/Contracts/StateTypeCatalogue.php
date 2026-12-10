<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts;

use App\Deprecated\States\Contracts\Work\WorkOccurrenceGuard;
use App\Deprecated\States\StateCatalog\StateTypeRegistry;
use App\Deprecated\Support\Ticks\TickingTypeList;

/**
 * What other Core areas use of the Hooks area's StateTypeRegistry.
 *
 * @deprecated
 */
interface StateTypeCatalogue
{
    /**
     * The guard that checks the work of a ticking state type is still live.
     */
    public function occurrenceGuardOf(string $typeKey): WorkOccurrenceGuard;

    /**
     * The schema version a frame of the state type is saved under.
     */
    public function schemaVersionOf(string $typeKey): int;

    /**
     * Every registered state type, by its key.
     */
    public function registry(): StateTypeRegistry;

    /**
     * The state types that hear the engine's tick.
     */
    public function ticking(): TickingTypeList;
}
