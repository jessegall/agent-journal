<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Support\LineBreakStyle;
use App\Http\Support\MarkdownBlock;
use App\Http\Support\SafeMarkdown;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One block of a text drawn from Markdown: its safe HTML, or a code block with its menu.
 */
#[TypeScript]
final class TextBlockData extends JournalData
{
    /**
     * @param  Option<string>  $html
     * @param  Option<CodeBlockData>  $code
     */
    public function __construct(
        public readonly Option $html,
        public readonly Option $code,
    ) {}

    /**
     * The blocks of the Markdown text, each code block named by the subject and its place; none for a text without a code
     * block, which shows as one piece of HTML.
     *
     * @param  string  $markdown
     * @param  string  $subject
     * @param  LineBreakStyle  $lineBreaks
     * @return list<TextBlockData>
     */
    public static function listOf(
        string $markdown,
        string $subject,
        LineBreakStyle $lineBreaks = LineBreakStyle::Joined,
    ): array {
        $blocks = SafeMarkdown::blocksOf($markdown, $lineBreaks);
        $hasCode = array_any($blocks, static fn (MarkdownBlock $block): bool => $block->code->isDefined());

        if (! $hasCode) {
            return [];
        }

        return self::listedOf($blocks, $subject);
    }

    /**
     * The text as one block for each of its paragraphs, lists and code blocks, each code block named by the subject and
     * its place.
     *
     * @param  string  $markdown
     * @param  string  $subject
     * @param  LineBreakStyle  $lineBreaks
     * @return list<TextBlockData>
     */
    public static function paragraphsOf(string $markdown, string $subject, LineBreakStyle $lineBreaks): array
    {
        return self::listedOf(SafeMarkdown::paragraphsOf($markdown, $lineBreaks), $subject);
    }

    /**
     * The blocks in order, each code block named by the subject and its place among them.
     *
     * @param  list<MarkdownBlock>  $blocks
     * @param  string  $subject
     * @return list<TextBlockData>
     */
    private static function listedOf(array $blocks, string $subject): array
    {
        $position = 0;
        $listed = [];

        foreach ($blocks as $block) {
            if ($block->code->isEmpty()) {
                $listed[] = self::from(['html' => $block->html]);

                continue;
            }

            $position++;

            $key = "{$subject}#{$position}";
            $code = CodeBlockData::of($key, $block->code->get(), $block->language, $block->firstLine);

            $listed[] = self::from(['code' => $code]);
        }

        return $listed;
    }
}
