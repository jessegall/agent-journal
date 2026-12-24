<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Options\Option;
use Domain\Automation\Data\ActionData;
use Domain\Automation\Data\TriggerData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\Limit;

/**
 * An automation as other domains get it: what it is called, when it runs and what it does then.
 */
interface AutomationContract extends ApiRecord
{
    /**
     * The actor who made the automation.
     */
    public string $actorId { get; }

    /**
     * Its number, which a user finds it with.
     */
    public int $number { get; }

    /**
     * What it is called.
     */
    public string $title { get; }

    /**
     * Whether it runs.
     */
    public AutomationStatus $status { get; }

    /**
     * When it runs.
     */
    public TriggerData $trigger { get; }

    /**
     * What it does.
     */
    public ActionData $action { get; }

    /**
     * The next moment it runs; none when it waits for none.
     *
     * @var Option<string>
     */
    public Option $nextAt { get; }

    /**
     * How often it may run at most.
     */
    public Limit $limit { get; }

    /**
     * The last time a run was admitted.
     *
     * @var Option<string>
     */
    public Option $lastRunAt { get; }

    /**
     * Which state of the run history the card represents.
     */
    public int $historyVersion { get; }

    /**
     * The integrations it uses, by their reference.
     *
     * @var array<string, array<string, mixed>>
     */
    public array $integrations { get; }

    /**
     * Which version of it this is.
     */
    public int $version { get; }
}
