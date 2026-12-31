<?php

declare(strict_types=1);

namespace Domain\Code\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * A comment or a question on lines of a file: what the person wrote, the lines as they stand in the message, and what
 * finds them in the file again.
 */
final class CodeCommentData extends CommandData
{
    /**
     * @param  string  $text
     * @param  string  $block
     * @param  string  $path
     * @param  int  $firstLine
     * @param  string  $code  the lines as they were
     * @param  bool  $isQuestion
     * @param  Option<string>  $quote  the words that find them; none for blank lines
     * @param  Option<string>  $quoteBefore
     * @param  Option<string>  $quoteAfter
     * @param  Option<int>  $quoteStart
     */
    public function __construct(
        #[Max(20000)]
        public readonly string $text,
        #[Max(100000)]
        public readonly string $block,
        #[Max(1024)]
        public readonly string $path,
        #[Min(1), Max(1000000)]
        public readonly int $firstLine,
        #[Max(100000)]
        public readonly string $code,
        public readonly bool $isQuestion,
        #[Max(1000)]
        public readonly Option $quote = new None(),
        #[Max(32)]
        public readonly Option $quoteBefore = new None(),
        #[Max(32)]
        public readonly Option $quoteAfter = new None(),
        public readonly Option $quoteStart = new None(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $text
     * @param  string  $block
     * @param  string  $path
     * @param  int  $firstLine
     * @param  string  $code
     * @param  bool  $isQuestion
     * @param  string|Option<string>|null  $quote
     * @param  string|Option<string>|null  $quoteBefore
     * @param  string|Option<string>|null  $quoteAfter
     * @param  int|Option<int>|null  $quoteStart
     * @return static
     */
    public static function new(
        string $text,
        string $block,
        string $path,
        int $firstLine,
        string $code,
        bool $isQuestion,
        string|Option|null $quote = null,
        string|Option|null $quoteBefore = null,
        string|Option|null $quoteAfter = null,
        int|Option|null $quoteStart = null,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
