<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\AgentProjectEvent;
use App\Http\Contracts\ListSubjectFact;
use App\Http\Dtos\ListSubject;
use App\Http\Enums\PageData;
use App\Http\Navigation\Contracts\ClientUpdate;

/**
 * An agent's projects changed: it works in these projects from its next start, starting in the main one, or in
 * scratch when it has none; its records moved from the earlier owner when its main project changed.
 *
 * @deprecated
 */
final readonly class AgentProjectsChanged implements AgentProjectEvent, ClientUpdate, ListSubjectFact
{
    /**
     * @param  list<string>  $projectIds
     * @param  list<string>  $previousProjectIds
     */
    public function __construct(
        public string $agentId,
        public string|null $mainProjectId,
        public array $projectIds,
        public string $previousOwnerKey,
        public array $previousProjectIds,
    ) {}

    /**
     * The global agent list, the projects that show their agents and the list of every project left or joined.
     */
    public function listSubjects(): iterable
    {
        yield ListSubject::of(PageData::AgentsList);
        yield ListSubject::of(PageData::Projects);

        foreach (array_unique([...$this->previousProjectIds, ...$this->projectIds]) as $projectId) {
            yield ListSubject::forProject(PageData::AgentsList, $projectId);
        }
    }
}
