<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Parsers;

use Closure;
use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Language\Grammar\ParseCursor;
use Domain\Scripts\Language\Lexing\SourcePositionData;
use Domain\Scripts\Language\ScriptNode;
use Domain\Scripts\Language\ScriptRegistry;

/**
 * Parses a statement: the registry names the keyword of its first word, and the keyword's syntax says what follows.
 */
final readonly class StatementParser
{
    private SyntaxReader $syntax;

    public function __construct(private ScriptRegistry $keywords)
    {
        $this->syntax = new SyntaxReader();
    }

    /**
     * Parses the statement at the cursor, refusing a word that stands only at the top of a script.
     */
    public function parse(ParseCursor $cursor): ScriptNode
    {
        return $this->parseWhere($cursor, false, static fn (ScriptKeyword $keyword): string => __(
            'scripts.language.grammar.parsers.statement.top_level',
            ['words' => Keyword::of($keyword)->words],
        ));
    }

    /**
     * Parses the line at the top of a script, such as USE, refusing a word that stands inside a handler.
     */
    public function parseTopLevel(ParseCursor $cursor): ScriptNode
    {
        return $this->parseWhere($cursor, true, static fn (): string => __(
            'scripts.language.grammar.parsers.handler.begins_with_on',
        ));
    }

    /**
     * Parses the line when its keyword stands at the right level, else refuses it with the given words.
     *
     * @param  ParseCursor  $cursor
     * @param  bool  $isTopLevel
     * @param  Closure(ScriptKeyword): string  $refusal
     * @return ScriptNode
     */
    private function parseWhere(ParseCursor $cursor, bool $isTopLevel, Closure $refusal): ScriptNode
    {
        $keyword = $this->keywordAt($cursor);

        if ($keyword->syntax()->isTopLevel !== $isTopLevel) {
            $cursor->refuse($refusal($keyword));
        }

        return $this->nodeOf($keyword, $cursor);
    }

    /**
     * The node of the keyword at the cursor, with the values its syntax reads.
     */
    private function nodeOf(ScriptKeyword $keyword, ParseCursor $cursor): ScriptNode
    {
        $declared = Keyword::of($keyword);
        $position = $cursor->here();

        $cursor->expectWords($declared->words);

        $values = $this->valuesOf($keyword, $cursor, $position);
        $node = $declared->node;

        return new $node(...$values, line: $position->line);
    }

    /**
     * The keyword whose words stand at the cursor, the one of most words when several do; refused when none does.
     */
    private function keywordAt(ParseCursor $cursor): ScriptKeyword
    {
        $matching = array_filter(
            $this->keywords->keywords(),
            static fn (ScriptKeyword $keyword): bool => $cursor->isAtWords(Keyword::of($keyword)->words),
        );

        usort(
            $matching,
            static fn (
                ScriptKeyword $first,
                ScriptKeyword $second,
            ): int => strlen(Keyword::of($second)->words) <=> strlen(Keyword::of($first)->words),
        );

        return $matching[0] ?? $cursor->refuse(__('scripts.language.grammar.parsers.statement.parse.refuse'));
    }

    /**
     * The node's values the keyword's syntax reads: the pieces on its line, and for a block its statements up to END
     * with the pieces after them.
     *
     * @param  ScriptKeyword  $keyword
     * @param  ParseCursor  $cursor
     * @param  SourcePositionData  $position
     * @return array<string, mixed>
     */
    private function valuesOf(ScriptKeyword $keyword, ParseCursor $cursor, SourcePositionData $position): array
    {
        $syntax = $keyword->syntax();

        if (! $syntax->isBlock) {
            return $this->syntax->read($syntax->piecesOnLine(), $cursor);
        }

        try {
            $cursor->enter();

            $values = [
                ...$this->syntax->read($syntax->piecesOnLine(), $cursor),
                'children' => $cursor->statements(),
                ...$this->syntax->read($syntax->piecesAfterBlock(), $cursor),
            ];

            $cursor->close(Keyword::of($keyword)->words, $position);
        } finally {
            $cursor->leave();
        }

        return $values;
    }
}
