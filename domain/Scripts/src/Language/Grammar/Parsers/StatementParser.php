<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Parsers;

use App\Engine\Scripting\Contracts\ScriptKeyword;
use App\Engine\Scripting\ScriptNode;
use App\Engine\Scripting\ScriptRegistry;
use Domain\Scripts\Language\Grammar\ParseCursor;
use Domain\Scripts\Language\Lexing\SourcePosition;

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
     * Parses the statement at the cursor.
     */
    public function parse(ParseCursor $cursor): ScriptNode
    {
        $position = $cursor->here();
        $keyword = $this->keywordAt($cursor);

        $cursor->next();

        $values = $this->valuesOf($keyword, $cursor, $position);

        $node = $keyword->node();

        return new $node(...$values, line: $position->line);
    }

    /**
     * The keyword of the word at the cursor, refusing a word no domain adds and one that stands only at the top of a script.
     */
    private function keywordAt(ParseCursor $cursor): ScriptKeyword
    {
        $refusal = __('scripts.language.grammar.parsers.statement.parse.refuse');
        $keyword = $this->keywords->keywordOf($cursor->text())->getOrCall(static fn (): never => $cursor->refuse($refusal));

        if ($keyword->syntax()->isTopLevel) {
            $cursor->refuse(__('scripts.language.grammar.parsers.statement.top_level', ['words' => $keyword::words()]));
        }

        return $keyword;
    }

    /**
     * The node's values the keyword's syntax reads: the pieces on its line, and for a block its statements up to END
     * with the pieces after them.
     *
     * @return array<string, mixed>
     */
    private function valuesOf(ScriptKeyword $keyword, ParseCursor $cursor, SourcePosition $position): array
    {
        $syntax = $keyword->syntax();

        if (! $syntax->isBlock) {
            return $this->syntax->read($syntax->piecesOnLine(), $cursor);
        }

        $cursor->enter();

        $values = [
            ...$this->syntax->read($syntax->piecesOnLine(), $cursor),
            'children' => $cursor->statements(),
            ...$this->syntax->read($syntax->piecesAfterBlock(), $cursor),
        ];

        $cursor->close($keyword::words(), $position);

        $cursor->leave();

        return $values;
    }
}
