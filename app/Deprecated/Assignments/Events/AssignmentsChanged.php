<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Events;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Assignments\AssignmentChange;
use App\Deprecated\Assignments\Enums\AssignmentReason;
use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Dtos\ListSubject;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
use App\Deprecated\Support\AssignmentResult;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Support\Str;
use App\Deprecated\Assignments\Events\AssignmentEvent;

/**
 * The one fact a command that changed assignments raises, after its transaction committed: who did it, why, and every
 * record whose holder changed. A command that changed nothing raises none. Delivery is not guaranteed and nothing is
 * kept to replay it.
 *
 * @deprecated
 */
final readonly class AssignmentsChanged implements AssignmentEvent, ClientUpdate, ListSubjectFact
{
    /**
     * @param  list<AssignmentChange>  $changes
     */
    public function __construct(
        public string $operationId,
        public ActorReference $actor,
        public AssignmentReason $reason,
        public array $changes,
        public DateTimeImmutable $occurredAt,
    ) {}

    /**
     * The fact of a change some actor made for a reason: a new operation id and the time now.
     */
    public static function forChange(ActorReference $actor, AssignmentReason $reason, AssignmentResult $change): self
    {
        return new self((string) Str::uuid(), $actor, $reason, $change->changes, CarbonImmutable::now());
    }

    /**
     * The tasks list and the agent lists, which show who holds each record.
     */
    public function listSubjects(): iterable
    {
        yield ListSubject::of(PageData::TasksList);
        yield ListSubject::of(PageData::AgentsList);
    }
}
