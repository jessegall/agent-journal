<?php

declare(strict_types=1);

namespace Domain\Automation\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to an automation or to one of its runs.
 */
interface AutomationEvent extends BusMessage
{
    /**
     * The id of the automation the event is about.
     */
    public string $automationId { get; }

    /**
     * The record the automation stands in, written type:id.
     */
    public string $place { get; }
}
