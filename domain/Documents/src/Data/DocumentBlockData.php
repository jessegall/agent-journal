<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Support\MarkdownText;
use Domain\Documents\Enums\DocumentBlockType;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One block of a revision's text as the reader draws it: its type, its text, and the first and last line of the
 * revision it was read from, which a comment on it keeps.
 *
 * @deprecated
 */
#[TypeScript]
final class DocumentBlockData extends Data
{
    /**
     * @param  string  $html  The text as safe HTML: a code block's text escaped, any other block's emphasis, code and
     *                        links drawn.
     */
    public function __construct(
        public readonly DocumentBlockType $type,
        public readonly string $text,
        public readonly string $html,
        public readonly int $firstLine,
        public readonly int $lastLine,
    ) {}

    public static function inlineBlock(DocumentBlockType $type, string $text, int $number): self
    {
        return new self($type, $text, MarkdownText::inlineHtmlOf($text), $number, $number);
    }
}
