<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;

/**
 * The condition of a trigger that asks nothing: every occurrence counts.
 */
final class OccurrenceConditionData extends TriggerConditionData
{
    /**
     * {@inheritDoc}
     *
     * @return Option<string>
     */
    #[Override]
    public function summary(): Option
    {
        return new None();
    }
}
