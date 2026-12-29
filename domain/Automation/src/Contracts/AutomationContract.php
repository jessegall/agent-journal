<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Options\Option;
use Domain\Automation\Data\ActionData;
use Domain\Automation\Data\CheckStateData;
use Domain\Automation\Data\TriggerData;
use Domain\Automation\Dto\ServiceAllowance;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\Limit;
use Illuminate\Support\Carbon;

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
     * Whether it may do its work, so it waits for no approval.
     */
    public bool $permitsWork { get; }

    /**
     * Whether its user still has to approve or refuse it.
     */
    public bool $awaitsDecision { get; }

    /**
     * What its check found last; none before the first run and without a check.
     *
     * @var Option<CheckStateData>
     */
    public Option $checkState { get; }

    /**
     * When a user approved it as it is now; none while no user did.
     *
     * @var Option<string>
     */
    public Option $approvedAt { get; }

    /**
     * When it was made.
     */
    public Carbon $createdAt { get; }

    /**
     * Which version of it this is.
     */
    public int $version { get; }

    /**
     * The changes in integrations their owners allowed it, so nobody approves each one.
     *
     * @return list<ServiceAllowance>
     */
    public function allowances(): array;
}
