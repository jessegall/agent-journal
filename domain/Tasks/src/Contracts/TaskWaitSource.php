<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Http\Data\CreationOptionData;
use Domain\Tasks\Dto\TaskWaitTarget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One sort of record a blocked task can wait for, such as a question; its events carry the record that settled.
 */
interface TaskWaitSource
{
    /**
     * The type of the records it waits for, such as question.
     */
    public function type(): string;

    /**
     * The record with the id as the actor may see it; none when it is gone or not the actor's to see.
     *
     * @param  Actor  $actor
     * @param  string  $subjectId
     * @return Option<TaskWaitTarget>
     */
    public function find(Actor $actor, string $subjectId): Option;

    /**
     * What a user can choose to wait for, the newest first; none for a type that is not chosen from a list.
     *
     * @param  Actor  $actor
     * @return list<CreationOptionData>
     */
    public function choices(Actor $actor): array;

    /**
     * What a screen says for each of the records, by its id; a record that is gone has none.
     *
     * @param  list<string>  $subjectIds
     * @return array<string, TaskWaitTarget>
     */
    public function targets(array $subjectIds): array;

    /**
     * The ids of the records that wait for a user, as a query; none for a type that never waits for one.
     *
     * @return Option<Builder<covariant Model>>
     */
    public function waitingForUser(): Option;
}
