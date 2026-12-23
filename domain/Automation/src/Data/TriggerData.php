<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Automation\Enums\TriggerType;
use Override;
use Spatie\LaravelData\Attributes\PropertyForMorph;
use Spatie\LaravelData\Contracts\PropertyMorphableData;

/**
 * When an automation runs: at a time, or when someone says something.
 */
abstract class TriggerData extends JournalData implements PropertyMorphableData
{
    public function __construct(
        #[PropertyForMorph]
        public readonly TriggerType $type = TriggerType::Time,
    ) {}

    /**
     * {@inheritDoc}
     *
     * @param  array{type: TriggerType}  $properties
     * @return class-string<self>
     */
    #[Override]
    public static function morph(array $properties): string
    {
        return match ($properties['type']) {
            TriggerType::Time => TimeTriggerData::class,
            TriggerType::Said => SaidTriggerData::class,
        };
    }

    /**
     * The time it waits for; none when it waits for words.
     *
     * @return Option<TimeTriggerData>
     */
    public function time(): Option
    {
        return None::create();
    }

    /**
     * The words it waits for; none when it waits for a time.
     *
     * @return Option<SaidTriggerData>
     */
    public function said(): Option
    {
        return None::create();
    }
}
