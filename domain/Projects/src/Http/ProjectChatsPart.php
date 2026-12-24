<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\Ids;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\InboxMembershipEvent;
use Domain\Core\Inboxes\Events\InboxEvent;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\Contracts\PlacedProjectPagePart;
use Domain\Projects\Data\ProjectPageData;
use Domain\Projects\Data\ProjectRowData;
use Domain\Projects\Data\ProjectSectionData;
use Domain\Projects\Dto\WorkingAgent;
use Domain\Projects\Http\Support\WorkingAgentReader;
use Domain\Projects\Models\Project;
use Override;

/**
 * The viewer's chats with the agents that work in a project, on its page.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ProjectChatsPart implements PlacedProjectPagePart
{
    /**
     * The most chats shown.
     */
    private const int SHOWN_MAXIMUM = 5;

    /**
     * The most chats whose changes reload the page, more than those shown, as a hidden one can come back.
     */
    private const int FOLLOWED_MAXIMUM = 100;

    public function __construct(
        private InboxesApi $inboxes,
        private CurrentActor $current,
        private WorkingAgentReader $agents,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(ProjectPageData $page, string $projectId): ProjectPageData
    {
        $project = Project::query()->findOrFail($projectId);
        $agents = $this->agents->agentsOf($project);
        $names = array_column($agents, 'name', 'actorId');

        if ($names === []) {
            return $page;
        }

        $chats = $this->inboxes->findMany(
            InboxFilters::shownTo($this->current->actor())
                ->withAnyOf(array_keys($names))
                ->withMembers()
                ->limit(self::SHOWN_MAXIMUM),
        );

        if ($chats->isEmpty()) {
            return $page;
        }

        $rowOf = self::rowOf(?, $names);

        return $page->withChats(ProjectSectionData::from([
            'title' => __('projects.page.chats.title'),
            'count' => $chats->count(),
            'rows' => $chats->map($rowOf)->values()->all(),
        ]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadEvents(string $projectId): array
    {
        $project = Project::query()->findOrFail($projectId);
        $agentIds = self::actorIdsOf($this->agents->agentsOf($project));

        if ($agentIds === []) {
            return [];
        }

        $filters = InboxFilters::forActor($this->current->actor())->withAnyOf($agentIds)->limit(self::FOLLOWED_MAXIMUM);
        $events = [];

        foreach ($this->inboxes->findMany($filters, new Ids()) as $chatId) {
            $events[] = DataResolver::broadcastNameAt(InboxEvent::class, RecordReference::to(Inbox::class, $chatId));
        }

        foreach ($agentIds as $agentId) {
            $agent = RecordReference::toActor($agentId);

            $events[] = DataResolver::broadcastNameAt(InboxMembershipEvent::class, $agent);
        }

        return $events;
    }

    /**
     * The actor of each agent, once.
     *
     * @param  list<WorkingAgent>  $agents
     * @return list<string>
     */
    private static function actorIdsOf(array $agents): array
    {
        $actorIds = array_column($agents, 'actorId');

        return array_values(array_unique($actorIds));
    }

    /**
     * The chat, with the agents of the project in it, and the way to it.
     *
     * @param  InboxContract  $chat
     * @param  array<string, string>  $names
     * @return ProjectRowData
     */
    private static function rowOf(InboxContract $chat, array $names): ProjectRowData
    {
        $members = array_intersect_key($names, array_flip($chat->memberActorIds()));

        return ProjectRowData::from([
            'key' => $chat->id,
            'icon' => Icon::Speech,
            'text' => $chat->label,
            'note' => implode(', ', $members),
            'href' => route('chats.show', $chat->id),
        ]);
    }
}
