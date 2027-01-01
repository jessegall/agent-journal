<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Data\JournalData;
use App\Casts\OptionCast;
use App\Engine\Options\Option;
use Domain\Questions\Enums\QuestionVerdict;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCast;

/**
 * An earlier version of a question: what it showed and the answer it got.
 */
final class QuestionVersionData extends JournalData
{
    /**
     * @param  int  $number
     * @param  list<ShownThingData>  $shows
     * @param  Option<QuestionVerdict>  $verdict  none when it was replaced before anyone answered
     * @param  Option<string>  $reason
     * @param  Option<string>  $answeredByActorId
     */
    public function __construct(
        public readonly int $number,
        #[DataCollectionOf(ShownThingData::class)]
        public readonly array $shows,
        #[WithCast(OptionCast::class, QuestionVerdict::class)]
        public readonly Option $verdict,
        public readonly Option $reason,
        public readonly Option $answeredByActorId,
    ) {}
}
