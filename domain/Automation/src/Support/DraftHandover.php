<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Domains\ActorIds;
use Domain\Automation\Dto\DraftNotice;
use Domain\Automation\Events\DraftGiven;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Models\AutomationDraft;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxMemberFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Leaves a draft to the agent of its chat, which reads of it with the next message it gets.
 */
final readonly class DraftHandover
{
    public function __construct(private InboxesApi $inboxes, private AgentsApi $agents, private Dispatcher $events) {}

    /**
     * Gives the draft to the agent, with what the line of that key says. Refused in a chat without one.
     */
    public function give(AutomationDraft $draft, string $lineKey, string $timezone): void
    {
        $home = $draft->homeReference();

        if (! $home->isOf(Inbox::class)) {
            throw AutomationRefused::noAgent();
        }

        $members = $this->inboxes->findMembers(InboxMemberFilters::inInbox($home->id), new ActorIds());
        $filters = AgentFilters::forActors($members)->undismissed();
        $agent = $this->agents->findFirst($filters)->getOrThrow(AutomationRefused::noAgent());

        $draft->handTo($agent->actorId);

        $line = __($lineKey, [
            'draft' => $draft->id,
            'timezone' => $timezone,
        ]);

        $notice = DraftNotice::of($agent->actorId, $draft, $line);

        $this->events->dispatch(new DraftGiven($notice->actorId(), $notice->source(), $notice->text()));
    }
}
