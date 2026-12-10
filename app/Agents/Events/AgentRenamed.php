<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Dtos\ListSubject;
use App\Http\Enums\PageData;
use App\Http\Navigation\Contracts\ClientUpdate;

/**
 * An agent was given a new name: the agent lists it is in and the projects it works in show the new one.
 *
 * @deprecated
 */
final readonly class AgentRenamed implements AgentEvent, ClientUpdate, ListSubjectFact
{
    /**
     * @param  list<string>  $projectIds
     */
    public function __construct(public string $agentId, public array $projectIds) {}

    /**
     * The global agent list, each project's agent list, and the projects that show their agents.
     */
    public function listSubjects(): iterable
    {
        yield ListSubject::of(PageData::AgentsList);
        yield ListSubject::of(PageData::Projects);

        foreach ($this->projectIds as $projectId) {
            yield ListSubject::forProject(PageData::AgentsList, $projectId);
        }
    }
}
