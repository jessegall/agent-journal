<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Contracts\Refusals;

use App\Deprecated\Processes\Data\RecoveryCall;

/**
 * A refusal that may name the tool call that gets the caller out of it, which a receipt keeps for a replay.
 *
 * @deprecated
 */
interface RefusalRecovery
{
    /**
     * The tool call that gets the caller out of the refusal, or null when none does.
     */
    public function recovery(): RecoveryCall|null;
}
