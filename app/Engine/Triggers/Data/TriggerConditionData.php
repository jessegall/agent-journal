<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Sometimes;

/**
 * One saved choice of a trigger, as the class its TriggeredOn names.
 */
abstract class TriggerConditionData extends JournalData
{
    /**
     * @param  string  $key  the key of the trigger
     */
    public function __construct(
        #[Max(80), Sometimes]
        public readonly string $key,
    ) {}

    /**
     * The values as a user reads them, without the words of the trigger; none when the label says it all.
     *
     * @return Option<string>
     */
    abstract public function summary(): Option;

    /**
     * The values as the row of the condition shows them; none when the label says it all.
     *
     * @return list<TriggerChipData>
     */
    public function chips(): array
    {
        return $this->summary()
            ->map(static fn (string $summary): array => [new TriggerChipData($summary)])
            ->getOrElse([]);
    }
}
