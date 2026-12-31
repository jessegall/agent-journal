<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use App\Engine\Options\Option;

/**
 * One wait of a task, as other domains get it.
 */
interface TaskWaitContract
{
    /**
     * The type of what it waits for, such as task, question, agent, message, process, plan, time, check or user.
     */
    public string $type { get; }

    /**
     * The id of the record it waits for; none for a time, a check or a block only a user opens.
     *
     * @var Option<string>
     */
    public Option $recordId { get; }

    /**
     * The time it waits for; none for any other type.
     *
     * @var Option<string>
     */
    public Option $until { get; }

    /**
     * Whether what it waits for happened.
     */
    public bool $isMet { get; }

    /**
     * Whether a user has to act before it can be met.
     */
    public bool $needsUser { get; }
}
