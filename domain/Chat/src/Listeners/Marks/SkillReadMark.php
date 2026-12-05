<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners\Marks;

use App\Skills\Events\SkillRead;
use Domain\Chat\Contracts\Marks\ChatMark;
use Domain\Chat\Dtos\MarkChange;
use Domain\Chat\Enums\ActivityMarkType;

/**
 * An agent read a skill while working in a conversation: that conversation shows one line naming the skill, and a
 * read with no conversation, or one no longer the agent's own, shows nothing.
 */
final readonly class SkillReadMark implements ChatMark
{
    public function __construct(private SkillRead $event) {}

    public function changes(): iterable
    {
        $origin = $this->event->origin;
        $address = $origin->address;

        if ($address === null || ! $this->event->admitsRecipient($address->recipient)) {
            return;
        }

        $snapshot = ActivityMarkType::SkillRead->snapshotOf($this->event->skillKey);

        yield MarkChange::occurrence($origin, $address, $snapshot);
    }
}
