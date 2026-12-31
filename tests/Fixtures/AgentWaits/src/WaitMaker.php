<?php

declare(strict_types=1);

namespace Tests\Fixtures\AgentWaits\src;

use Domain\Core\Agents\Data\AgentWaitData;
use Domain\Core\Agents\Enums\AgentWaitReason;
use Domain\Core\Agents\Enums\WaitNext;

/**
 * A class that makes a wait from its reason, and two whose words and next step are its own.
 */
final readonly class WaitMaker
{
    /**
     * The wait as it has to be made.
     */
    public function fromReason(): AgentWaitData
    {
        return AgentWaitData::for(AgentWaitReason::Place);
    }

    /**
     * A wait without a word.
     */
    public function withoutWords(): AgentWaitData
    {
        // The next step does not belong to the reason either.
        return new AgentWaitData(AgentWaitReason::Place, WaitNext::TriesAgain, '');
    }

    /**
     * A wait from values.
     */
    public function fromValues(): AgentWaitData
    {
        return AgentWaitData::from(['reason' => 'place', 'next' => 'tries_again', 'line' => '']);
    }
}
