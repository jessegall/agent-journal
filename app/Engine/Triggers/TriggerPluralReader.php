<?php

declare(strict_types=1);

namespace App\Engine\Triggers;

use App\Engine\Triggers\Data\MessageWordConditionData;
use App\Engine\Triggers\Data\TriggerPluralData;

/**
 * Reads the forms the words of a trigger count in, for as many words as one trigger holds.
 */
final readonly class TriggerPluralReader
{
    /**
     * The forms of each of the words.
     *
     * @param  list<string>  $words
     * @return list<TriggerPluralData>
     */
    public function read(array $words): array
    {
        return array_map(
            static fn (string $word): TriggerPluralData => new TriggerPluralData($word, SpokenWords::formsOf($word)),
            array_slice($words, 0, MessageWordConditionData::MOST_WORDS),
        );
    }
}
