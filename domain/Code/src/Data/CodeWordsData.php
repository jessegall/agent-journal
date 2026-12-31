<?php

declare(strict_types=1);

namespace Domain\Code\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonInterface;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One comment or answer in a talk about lines of a file. Only the start names the
 * lines and can be answered and resolved.
 */
#[TypeScript]
final class CodeWordsData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $authorName
     * @param  CarbonInterface  $time
     * @param  string  $text
     * @param  string  $html  the text with its Markdown drawn
     * @param  string  $path
     * @param  bool  $isQuestion
     * @param  int  $firstLine  the line the comment stood on when it was written
     * @param  Option<string>  $quote
     * @param  Option<string>  $quoteBefore
     * @param  Option<string>  $quoteAfter
     * @param  Option<int>  $quoteStart
     * @param  Option<string>  $replyHref
     * @param  Option<string>  $resolveHref
     * @param  Option<string>  $reopenHref
     */
    public function __construct(
        public readonly string $key,
        public readonly string $authorName,
        public readonly CarbonInterface $time,
        public readonly string $text,
        public readonly string $html,
        public readonly string $path,
        public readonly bool $isQuestion,
        public readonly int $firstLine,
        public readonly Option $quote = new None(),
        public readonly Option $quoteBefore = new None(),
        public readonly Option $quoteAfter = new None(),
        public readonly Option $quoteStart = new None(),
        public readonly Option $replyHref = new None(),
        public readonly Option $resolveHref = new None(),
        public readonly Option $reopenHref = new None(),
    ) {}
}
