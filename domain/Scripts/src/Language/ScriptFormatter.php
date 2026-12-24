<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Options\Option;
use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Enums\ScriptGrammarWord;
use Domain\Scripts\Keywords\ActorStoreKeyword;
use Domain\Scripts\Keywords\ForEachKeyword;
use Domain\Scripts\Keywords\GlobalScopeKeyword;
use Domain\Scripts\Keywords\GlobalStoreKeyword;
use Domain\Scripts\Keywords\IfKeyword;
use Domain\Scripts\Keywords\LocalScopeKeyword;
use Domain\Scripts\Keywords\LocalStoreKeyword;
use Domain\Scripts\Keywords\OnKeyword;
use Domain\Scripts\Keywords\UseKeyword;

/**
 * Puts a script in its order: every USE at the top, the GLOBAL SCOPE, the stores, then the blocks with each LOCAL SCOPE
 * directly above its ON, one blank line between two parts and two blocks. A comment stays with the line under it, a
 * line that is no part of a script stays where the blocks are, and no line is ever lost.
 */
final readonly class ScriptFormatter
{
    /**
     * The comment start.
     */
    private const string COMMENT_START = '#';

    /**
     * The end word.
     */
    private const string END_WORD = ScriptGrammarWord::End->value;

    /**
     * The script in its order.
     */
    public static function format(string $source): string
    {
        $sorted = new ScriptLineSorter();

        foreach (self::piecesOf($source) as $piece) {
            $sorted->add($piece);
        }

        return $sorted->text();
    }

    /**
     * The script as pieces: one line or a whole block, each with the comments above it.
     *
     * @param  string  $source
     * @return list<ScriptPiece>
     */
    private static function piecesOf(string $source): array
    {
        $lines = preg_split('/\R/', rtrim($source)) ?: [];
        $pieces = [];
        $comments = [];
        $block = [];
        $depth = 0;

        foreach ($lines as $line) {
            $trimmed = trim($line);
            $isBlank = Option::fromValue($trimmed)->isEmpty();
            $isComment = str_starts_with($trimmed, self::COMMENT_START);

            if ($depth > 0) {
                $block[] = rtrim($line);

                $depth += self::depthChangeOf($trimmed);

                if ($depth === 0) {
                    $pieces[] = new ScriptPiece(ScriptPieceType::Block, $block);

                    $block = [];
                }

                continue;
            }

            if ($isBlank) {
                continue;
            }

            if ($isComment) {
                $comments[] = $trimmed;

                continue;
            }

            $type = self::typeOf($trimmed);

            if ($type->is(ScriptPieceType::Block)) {
                $block = [...$comments, $trimmed];

                $comments = [];
                $depth = 1;

                continue;
            }

            $pieces[] = new ScriptPiece($type, [...$comments, $trimmed]);

            $comments = [];
        }

        $rest = [...$block, ...$comments];

        if ($rest !== []) {
            $pieces[] = new ScriptPiece(ScriptPieceType::Other, $rest);
        }

        return $pieces;
    }

    /**
     * What the line starts: an import, the global scope, a store, a local scope, a block or something else.
     */
    private static function typeOf(string $line): ScriptPieceType
    {
        return match (true) {
            self::startsWith($line, Keyword::of(UseKeyword::class)->words) => ScriptPieceType::Import,
            self::startsWith($line, Keyword::of(GlobalScopeKeyword::class)->words) => ScriptPieceType::GlobalScope,
            self::startsWith($line, Keyword::of(LocalStoreKeyword::class)->words),
            self::startsWith($line, Keyword::of(GlobalStoreKeyword::class)->words),
            self::startsWith($line, Keyword::of(ActorStoreKeyword::class)->words) => ScriptPieceType::Store,
            self::startsWith($line, Keyword::of(LocalScopeKeyword::class)->words) => ScriptPieceType::LocalScope,
            self::startsWith($line, Keyword::of(OnKeyword::class)->words) => ScriptPieceType::Block,
            default => ScriptPieceType::Other,
        };
    }

    /**
     * How the line changes how deep the block is: a line that opens one goes in, an END comes out.
     */
    private static function depthChangeOf(string $line): int
    {
        $opensCondition = self::startsWith($line, Keyword::of(IfKeyword::class)->words);
        $opens = $opensCondition || self::startsWith($line, Keyword::of(ForEachKeyword::class)->words);

        if ($opens) {
            return 1;
        }

        if ($line === self::END_WORD) {
            return -1;
        }

        return 0;
    }

    /**
     * Whether the line starts with the words, as a whole word.
     */
    private static function startsWith(string $line, string $words): bool
    {
        return $line === $words || str_starts_with($line, $words.' ');
    }
}
