<?php

declare(strict_types=1);

namespace Domain\Rules\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a rule.
 */
interface RuleEvent extends BusMessage
{
    /**
     * The number the record goes by.
     */
    public int $number { get; }

    /**
     * The id of the rule the event is about.
     */
    public string $ruleId { get; }
}
