<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Choices;

use App\Engine\Triggers\Contracts\TriggerChoices;
use App\Engine\Triggers\Data\TriggerChoiceData;
use App\Engine\Triggers\Enums\MessageFeature;
use Override;

/**
 * What a message can have to count.
 */
final readonly class MessageFeatureChoices implements TriggerChoices
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function choices(): array
    {
        $each = array_map(self::choiceOf(...), MessageFeature::cases());

        return [new TriggerChoiceData(__('core.triggers.features.any'), []), ...$each];
    }

    /**
     * The choice of one of them.
     */
    private static function choiceOf(MessageFeature $feature): TriggerChoiceData
    {
        return new TriggerChoiceData(__("core.triggers.features.{$feature->value}"), [$feature->value]);
    }
}
