<?php

declare(strict_types=1);

namespace App\States\Concerns;

use App\Agents\Inputs\SkillLoaded;
use App\Drivers\Hooks\Contracts\HookResponder;
use App\Skills\Commands\RecordSkillRead\RecordSkillReadCommand;
use App\States\Contracts\ConversationFrame;
use App\States\Data\FactAddress;
use App\States\Decisions\Decision;
use App\States\Inputs\Contracts\HookHandler;
use Generator;

/**
 * A message state's agent in its inbox: what the agent does while the frame is on its stack, a skill it loads
 * included, is addressed to it there.
 *
 * @phpstan-require-implements ConversationFrame
 * @phpstan-require-implements HookHandler
 * @phpstan-require-implements HookResponder
 */
trait AddressesInboxConversation
{
    /**
     * The agent itself in this inbox: where what it does while this frame is on its stack is addressed.
     */
    public function conversationAddress(): FactAddress
    {
        return FactAddress::agentIn($this->agentId, $this->inboxId);
    }

    /**
     * A skill the agent loads is recorded as read in this conversation.
     *
     * @return Generator<int, RecordSkillReadCommand|Decision>
     */
    public function onSkillLoaded(SkillLoaded $input): Generator
    {
        $address = $this->conversationAddress();

        yield new RecordSkillReadCommand($input->hook->sessionId, $input->skillKey, $input->evidence, $address);

        yield Decision::allow();
    }
}
