<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxMemberActors;
use Domain\Core\Inboxes\InboxMemberFilters;
use Domain\Integrations\Models\ChatProject;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\ProjectFilters;

/**
 * Finds the project of a chat: the one a user gave it, or else the one an agent there works in.
 */
#[ReadsWholeTable('one project for each chat of a list, newest first', ['chat_projects'])]
final readonly class ChatProjectReader
{
    public function __construct(
        private InboxesApi $inboxes,
        private ProjectsApi $projects,
        private WorkingProjectReader $working,
    ) {}

    /**
     * The project with its repository; none for a chat without one.
     *
     * @param  string  $inboxId
     * @return Option<ProjectContract>
     */
    public function projectOf(string $inboxId): Option
    {
        return Option::fromArraysValue($this->projectsOf([$inboxId]), $inboxId);
    }

    /**
     * The projects of the given chats, by inbox id, leaving out chats without a project.
     *
     * @param  list<string>  $inboxIds
     * @param  bool  $withRepository
     * @return array<string, ProjectContract>
     */
    public function projectsOf(array $inboxIds, bool $withRepository = true): array
    {
        if ($inboxIds === []) {
            return [];
        }

        $given = ChatProject::query()->whereIn('inbox_id', $inboxIds)->distinct('inbox_id')->orderBy('inbox_id')
            ->latest('id')->toBase()->pluck('project_id', 'inbox_id')->all();

        $withoutProject = array_values(array_diff($inboxIds, array_keys($given)));
        $ids = [...$given, ...$this->projectsOfMembers($withoutProject)];

        if ($ids === []) {
            return [];
        }

        $filters = ProjectFilters::all()->only(array_values(array_unique($ids)));
        $filters = $withRepository ? $filters->withRepository() : $filters;

        $found = $this->projects->findMany($filters)->keyBy('id');

        return array_filter(array_map($found->get(...), $ids));
    }

    /**
     * The project of the first member working in one, for each chat that has no assigned project.
     *
     * @param  list<string>  $inboxIds
     * @return array<string, string>
     */
    private function projectsOfMembers(array $inboxIds): array
    {
        if ($inboxIds === []) {
            return [];
        }

        $filters = InboxMemberFilters::inInbox($inboxIds);
        $members = $this->inboxes->findMembers($filters, new InboxMemberActors());
        $known = [];
        $projects = [];

        foreach ($members as $inboxId => $actorIds) {
            foreach ($actorIds as $actorId) {
                $project = $known[$actorId] ??= $this->working->projectOf($actorId);

                if ($project->isDefined()) {
                    $projects[$inboxId] = $project->get();

                    break;
                }
            }
        }

        return $projects;
    }
}
