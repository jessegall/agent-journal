<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Contracts;

use App\Engine\Triggers\Data\TriggerChoiceData;

/**
 * Gives what a choice of a condition offers.
 */
interface TriggerChoices
{
    /**
     * The choices in the order they are offered.
     *
     * @return list<TriggerChoiceData>
     */
    public function choices(): array;
}
