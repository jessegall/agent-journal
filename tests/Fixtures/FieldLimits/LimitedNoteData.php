<?php

declare(strict_types=1);

namespace Tests\Fixtures\FieldLimits;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * A form with two limited fields, one of them optional, and one that takes any length.
 */
final class LimitedNoteData extends CommandData
{
    public const int TITLE_LIMIT = 37;

    /**
     * @param  string  $title
     * @param  string  $body
     * @param  Option<string>  $summary
     */
    public function __construct(
        #[Max(self::TITLE_LIMIT)]
        public readonly string $title,
        public readonly string $body,
        #[Max(12)]
        public readonly Option $summary = new None(),
    ) {}
}
