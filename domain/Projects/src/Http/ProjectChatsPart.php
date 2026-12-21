<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\InboxEvent;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Projects\Contracts\ProjectPagePart;
use Domain\Projects\Data\ProjectPageData;
use Domain\Projects\Data\ProjectRowData;
use Domain\Projects\Data\ProjectSectionData;
use Domain\Projects\Models\Project;
use Override;

/**
 * The viewer's chats with the agents that work in a project, on its page.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ProjectChatsPart implements ProjectPagePart
{
    /**
     * The most chats shown.
     */
    private const int SHOWN_MAXIMUM = 5;

    public function __construct(
        private InboxesApi $inboxes,
        private CurrentActor $current,
        private ActorNameReader $names,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(ProjectPageData $page, string $projectId): ProjectPageData
    {
        $project = Project::query()->findOrFail($projectId);
        $checkoutActorIds = $project->allWorkingCheckouts()->pluck('actor_id')->all();
        $actorIds = array_values(array_unique([...$checkoutActorIds, ...$project->folderAgentActorIds()]));

        if ($actorIds === []) {
            return $page;
        }

        $chats = $this->inboxes->findMany(
            InboxFilters::shownTo($this->current->actor())
                ->withAnyOf($actorIds)
                ->withMembers()
                ->limit(self::SHOWN_MAXIMUM),
        );

        if ($chats->isEmpty()) {
            return $page;
        }

        $names = $this->names->namesOf($actorIds);
        $rowOf = static fn (InboxContract $chat): ProjectRowData => self::rowOf($chat, $names);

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
        return [InboxEvent::class];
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
