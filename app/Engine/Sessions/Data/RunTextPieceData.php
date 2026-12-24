<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ExternalId;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * The next whole lines of a text an agent shows in its terminal: which text they belong to, and their place in it.
 */
final class RunTextPieceData extends CommandData
{
    /**
     * @param  string  $textId  the driver's own id of the text
     * @param  int  $index  the place of the lines among the pieces of the text, from zero
     * @param  string  $words  empty when the text ended with the piece before
     * @param  Option<string>  $writtenAt  when the driver wrote the text, as its transcript says; none when unknown
     */
    public function __construct(
        #[ExternalId('the driver')]
        public readonly string $textId,
        #[Min(0)]
        public readonly int $index,
        #[Present, Max(100_000)]
        public readonly string $words,
        public readonly Option $writtenAt,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $textId
     * @param  int  $index
     * @param  string  $words
     * @param  Option<string>  $writtenAt
     * @return static
     */
    public static function new(string $textId, int $index, string $words, Option $writtenAt = new None()): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * When the driver wrote the text; none when it gave no time, or one in a form that is no time.
     *
     * @return Option<CarbonImmutable>
     */
    public function writtenMoment(): Option
    {
        return $this->writtenAt
            ->filter(static fn (string $moment): bool => strtotime($moment) !== false)
            ->map(CarbonImmutable::parse(...));
    }
}
