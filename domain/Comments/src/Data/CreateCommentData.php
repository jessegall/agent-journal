<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\RecordReferenceText;
use Domain\Comments\Attributes\CommentableRecord;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What a new comment is made with.
 */
final class CreateCommentData extends CommandData
{
    /**
     * The most characters of a text a comment quotes.
     */
    public const int QUOTE_LIMIT = 1000;

    /**
     * The most characters kept of what stands before and after the quoted words.
     */
    private const int AROUND_LIMIT = 32;

    /**
     * @param  string  $text
     * @param  string  $record
     * @param  Option<string>  $quote  the words of the record's text it is about; none for a comment on the whole
     * @param  Option<string>  $quoteBefore  what stands right before those words
     * @param  Option<string>  $quoteAfter  what stands right after them
     * @param  Option<int>  $quoteStart  where they start in the plain text
     * @param  Option<string>  $messageId  the message of the chat it is about; none for a comment on any other record
     */
    public function __construct(
        #[Trimmed]
        #[Max(4000)]
        public readonly string $text,
        #[Max(64), RecordReferenceText, CommentableRecord]
        public readonly string $record,
        #[Max(self::QUOTE_LIMIT)]
        public readonly Option $quote,
        #[Max(self::AROUND_LIMIT)]
        public readonly Option $quoteBefore,
        #[Max(self::AROUND_LIMIT)]
        public readonly Option $quoteAfter,
        #[Min(0), Max(2147483647)]
        public readonly Option $quoteStart,
        #[Ulid]
        public readonly Option $messageId,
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

    /**
     * The same comment about the message.
     */
    public function onMessage(string $messageId): self
    {
        return clone ($this, ['messageId' => new Some($messageId)]);
    }

    /**
     * The same comment about these words.
     */
    public function withQuote(string $quote): self
    {
        return clone ($this, ['quote' => new Some($quote)]);
    }
}
