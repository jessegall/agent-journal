<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Requests;

use Domain\Automation\Data\TimeTriggerData;
use Domain\Automation\Enums\TriggerType;
use Illuminate\Container\Attributes\Scoped;

/**
 * A time and its repeat as they stand in a form that is not saved yet.
 */
#[Scoped]
final class NextTimesRequest extends AutomationTimeRequest
{
    /**
     * The checked time; a form that is not filled in yet or names another trigger is refused at its fields.
     */
    public function trigger(): TimeTriggerData
    {
        return TimeTriggerData::validateAndCreate([
            'type' => TriggerType::Time->value,
            ...$this->all(),
        ]);
    }
}
