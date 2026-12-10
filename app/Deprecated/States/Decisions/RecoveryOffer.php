<?php

declare(strict_types=1);

namespace App\Deprecated\States\Decisions;

use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\States\AgentState;

/**
 * @deprecated
 */
final readonly class RecoveryOffer
{
    /**
     * @param  Command<mixed>  $whenAccepted
     */
    public function __construct(public AgentState $state, public Command $whenAccepted) {}
}
