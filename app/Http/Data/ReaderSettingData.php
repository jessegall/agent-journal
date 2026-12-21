<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Enums\ReaderMark;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A setting of a record drawn as a dropdown, such as an agent's model; choosing a value saves it at once.
 */
#[TypeScript]
final class ReaderSettingData extends JournalData
{
    /**
     * @param  string  $title
     * @param  list<ReaderChoiceData>  $choices
     * @param  Option<ReaderMark>  $mark  how the value is drawn beside it; none for one that is only words
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(ReaderChoiceData::class)]
        public readonly array $choices,
        public readonly Option $mark = new None(),
    ) {}

    /**
     * The value chosen now, as its mark draws it; none while nothing is chosen.
     *
     * @return Option<int>
     */
    public function currentLevel(): Option
    {
        foreach ($this->choices as $choice) {
            if ($choice->isCurrent) {
                return $choice->level;
            }
        }

        return new None();
    }
}
