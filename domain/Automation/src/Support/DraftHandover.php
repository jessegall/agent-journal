<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use Domain\Automation\Dto\DraftNotice;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Models\AutomationDraft;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Leaves a draft to the agent of its chat, which is told of it with the next message it gets.
 */
final readonly class DraftHandover
{
    public function __construct(private InboxesApi $inboxes, private AgentsApi $agents) {}

    /**
     * Gives the draft to the agent, with what the line of that key says. Refused in a chat without one.
     */
    public function give(AutomationDraft $draft, string $lineKey, string $timezone): void
    {
        $home = $draft->homeReference();

        if (! $home->isOf(Inbox::class)) {
            throw AutomationRefused::noAgent();
        }

        $members = AgentFilters::forActors($this->inboxes->findMemberIds($home->id))->undismissed();
        $agent = $this->agents->findFirst($members)->getOrThrow(AutomationRefused::noAgent());

        $draft->handTo($agent->actorId);

        $line = __($lineKey, [
            'draft' => $draft->id,
            'timezone' => $timezone,
        ]);

        $this->agents->holdNotice(DraftNotice::of($agent->actorId, $draft, $line));
    }
}
