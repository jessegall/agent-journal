<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Overview\OverviewReader;
use Domain\Core\Agents\Messages\TakeoverTextWriter;

/**
 * Everything an agent has to know before it goes on: the sections of the domains, and what it missed in its chat while
 * another driver worked there.
 */
final readonly class AgentOverview
{
    public function __construct(private OverviewReader $sections, private TakeoverTextWriter $takeover) {}

    /**
     * The texts of the overview; none for an agent with nothing to know.
     *
     * @param  Actor  $actor
     * @param  Option<string>  $inboxId  the chat the agent works in
     * @param  list<string>  $otherTexts  what the agent reads in the same answer
     * @return list<string>
     */
    public function textsFor(Actor $actor, Option $inboxId = new None(), array $otherTexts = []): array
    {
        $missed = [...$this->missedBy($actor, $inboxId)];

        return [...$this->sections->textsFor($actor, [...$missed, ...$otherTexts]), ...$missed];
    }

    /**
     * What was written in the chat while the agent worked with another driver; none when it did not.
     *
     * @param  Actor  $actor
     * @param  Option<string>  $inboxId
     * @return Option<string>
     */
    public function missedBy(Actor $actor, Option $inboxId = new None()): Option
    {
        return $inboxId->flatMap($this->takeover->textFor($actor, ?));
    }
}
