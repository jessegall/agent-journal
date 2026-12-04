<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners\Marks;

use App\Http\Navigation\Enums\Icon;
use App\Processes\Enums\Tone;
use App\Skills\Events\SkillRead;
use Domain\Chat\Contracts\Marks\ChatMark;
use Domain\Chat\Data\MarkSnapshot;
use Domain\Chat\Dtos\MarkChange;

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

        $key = $this->event->skillKey;
        $snapshot = MarkSnapshot::bounded("Skill {$key} loaded", Icon::Skills, Tone::Note, 'Loaded', null, $key, null);

        yield MarkChange::occurrence($origin, $address, $snapshot);
    }
}
