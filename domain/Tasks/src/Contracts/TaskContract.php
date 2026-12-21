<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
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
     * Its status as users read it.
     */
    public function statusLabel(): string;

    /**
     * Whether it is completed or cancelled.
     */
    public function hasEnded(): bool;
}
