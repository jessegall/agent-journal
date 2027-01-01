<?php

declare(strict_types=1);

namespace App\Engine\Search\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * The first and last moment a day or a time given to a search stands for.
 */
final class SearchedMoment extends JournalDto
{
    /**
     * A day such as 2026-12-30, or a time with or without its offset.
     */
    private const string PATTERN = '/^\d{4}-\d{2}-\d{2}([T ]\d{2}:\d{2}(:\d{2}(\.\d+)?)?(Z|[+-]\d{2}:?\d{2})?)?$/';

    public function __construct(
        public readonly CarbonImmutable $first,
        public readonly CarbonImmutable $last,
    ) {}

    /**
     * The moments of a day or a time, in the time zone the records are kept in; none for text that writes neither.
     *
     * @param  string  $moment
     * @return Option<self>
     */
    public static function read(string $moment): Option
    {
        if (! Str::isMatch(self::PATTERN, $moment)) {
            return new None();
        }

        $read = CarbonImmutable::parse($moment)->setTimezone(config('app.timezone'));

        if (strlen($moment) > strlen('2026-12-30')) {
            return new Some(new self($read, $read));
        }

        return new Some(new self($read->startOfDay(), $read->endOfDay()));
    }
}
