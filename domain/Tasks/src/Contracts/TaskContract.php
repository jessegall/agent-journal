<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Options\Option;
use Domain\Tasks\Enums\TaskStatus;

/**
 * A task as other domains get it: its number and title, and how far it is.
 */
interface TaskContract extends ApiRecord
{
    /**
     * The number that names it.
     */
    public int $number { get; }

    /**
     * What is to be done, in one line.
     */
    public string $title { get; }

    /**
     * Where the task stands.
     */
    public TaskStatus $status { get; }

    /**
     * The actor who has the task, if it has a holder.
     *
     * @var Option<string>
     */
    public Option $holderActorId { get; }

    /**
     * When somebody last started the task, if anybody did.
     *
     * @var Option<string>
     */
    public Option $startedAt { get; }

    /**
     * When it was completed or cancelled, if it was.
     *
     * @var Option<string>
     */
    public Option $endedAt { get; }

    /**
     * Since when it is blocked, if it is; an open task that is held back has none.
     *
     * @var Option<string>
     */
    public Option $waitingSince { get; }

    /**
     * What it waits for; a blocked task with nothing left that opens it waits for a user.
     *
     * @return list<TaskWaitContract>
     *
     * @throws RelationNotSelected when the waits were not selected
     */
    public function waits(): array;

    /**
     * Its status as users read it.
     */
    public function statusLabel(): string;

    /**
     * Whether it is completed or cancelled.
     */
    public function hasEnded(): bool;
}
