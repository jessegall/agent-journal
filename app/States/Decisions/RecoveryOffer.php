<?php

declare(strict_types=1);

namespace App\States\Decisions;

use App\Bus\Contracts\Command;
use App\States\AgentState;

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
