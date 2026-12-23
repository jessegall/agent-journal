<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Automation\Enums\RunStatus;

/**
 * A run of an automation as other domains get it: when it ran and how it ended.
 */
interface AutomationRunContract extends ApiRecord
{
    /**
     * The id of the automation that ran.
     */
    public string $automationId { get; }

    /**
     * How far it is.
     */
    public RunStatus $status { get; }

    /**
     * The moment it was to run.
     */
    public CarbonImmutable $scheduledAt { get; }

    /**
     * Why it failed, in a few words; none when it did not.
     *
     * @var Option<string>
     */
    public Option $reason { get; }
}
