<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Events;

use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Dtos\ListSubject;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
use DateTimeImmutable;
use App\Deprecated\Projects\Events\ConnectionEvent;

/**
 * A project was connected from another machine and recorded under its key. Raised after the transaction committed.
 *
 * @deprecated
 */
final readonly class ProjectCreated implements ClientUpdate, ConnectionEvent, ListSubjectFact
{
    public function __construct(
        public string $projectId,
        public DateTimeImmutable $occurredAt,
    ) {}

    /**
     * The projects list and choices, and the agent lists that offer the project as a filter.
     */
    public function listSubjects(): iterable
    {
        yield ListSubject::of(PageData::Projects);
        yield ListSubject::of(PageData::AgentsList);
    }
}
