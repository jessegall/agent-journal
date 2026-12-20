<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\RecordReferenceText;
use Domain\Comments\Attributes\CommentableRecord;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new comment is made with.
 */
final class CreateCommentData extends CommandData
{
    /**
     * @param  string  $text
     * @param  string  $record
     * @param  Option<string>  $quote  the words of the record's text it is about; none for a comment on the whole
     */
    public function __construct(
        #[Trimmed]
        #[Max(4000)]
        public readonly string $text,
        #[Max(64), RecordReferenceText, CommentableRecord]
        public readonly string $record,
        #[Max(1000)]
        public readonly Option $quote,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $text
     * @param  string  $record
     * @param  string|Option<string>|null  $quote
     * @return static
     */
    public static function new(string $text, string $record, string|Option|null $quote = null): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
