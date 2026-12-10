<?php

declare(strict_types=1);

namespace App\Deprecated\States\Concerns;

use App\Agents\Inputs\SkillLoaded;
use App\Deprecated\Drivers\Hooks\Contracts\HookResponder;
use App\Deprecated\Skills\Commands\RecordSkillRead\RecordSkillReadCommand;
use App\Deprecated\States\Contracts\InboxWorkFrame;
use App\Deprecated\States\Data\FactAddress;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\Inputs\Contracts\HookHandler;
use Generator;

/**
 * A message state's agent in its inbox: what the agent does while the frame is on its stack, a skill it loads
 * included, is addressed to it there.
 *
 * @phpstan-require-implements InboxWorkFrame
 * @phpstan-require-implements HookHandler
 * @phpstan-require-implements HookResponder
 *
 * @deprecated
 */
trait AddressesWorkInbox
{
    /**
     * The agent itself in this inbox: where what it does while this frame is on its stack is addressed.
     */
    public function inboxAddress(): FactAddress
    {
        return FactAddress::agentIn($this->agentId, $this->inboxId);
    }

    /**
     * A skill the agent loads is recorded as read in this inbox.
     *
     * @return Generator<int, RecordSkillReadCommand|StateReplyDecision>
     */
    public function onSkillLoaded(SkillLoaded $input): Generator
    {
        $address = $this->inboxAddress();

        yield new RecordSkillReadCommand(
            $input->hook->sessionId,
            skillKey: $input->skillKey,
            evidence: $input->evidence,
            address: $address,
        );
        yield StateReplyDecision::allow();
    }
}
