<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Exceptions;

use LogicException;

/**
 * Thrown when a trigger listens to something it cannot work with.
 */
final class TriggerUnfit extends LogicException
{
    /**
     * The refusal of the trigger with what it lacks.
     *
     * @param  class-string  $trigger
     * @param  string  $lack
     * @return self
     */
    public static function source(string $trigger, string $lack): self
    {
        return new self("The source of {$trigger} is not {$lack}.");
    }

    /**
     * The refusal of the trigger whose condition is no TriggerConditionData.
     *
     * @param  class-string  $trigger
     * @return self
     */
    public static function condition(string $trigger): self
    {
        return new self("The condition of {$trigger} is no TriggerConditionData.");
    }
}
