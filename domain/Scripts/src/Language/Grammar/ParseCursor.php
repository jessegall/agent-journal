<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\SourceSpan;
use App\Engine\Parsing\TokenCursor;
use Domain\Scripts\Enums\ScriptGrammarWord;
use Domain\Scripts\Language\Grammar\Nodes\ConditionNode;
use Domain\Scripts\Language\Grammar\Nodes\OperandNode;
use Domain\Scripts\Language\Lexing\ScriptSource;
use Domain\Scripts\Language\Lexing\ScriptToken;
use Domain\Scripts\Language\Lexing\ScriptTokenType;
use Domain\Scripts\Language\Lexing\SourcePositionData;
use Domain\Scripts\Language\ScriptNode;
use Domain\Scripts\Language\ScriptSyntaxError;
use Override;

/**
 * The one object a parse travels with: the tokens of the script and how deep its IFs nest. It is handed to the parser of
 * each part, which reads the parts inside from it.
 *
 * @extends TokenCursor<ScriptToken>
 */
final class ParseCursor extends TokenCursor
{
    /**
     * The nesting limit.
     */
    private const int NESTING_LIMIT = 4;

    private int $depth = 0;

    /**
     * @var list<ScriptSyntaxError>
     */
    private array $mistakes = [];

    /**
     * @param  ScriptParser  $parser
     * @param  ScriptSource  $source
     * @param  list<ScriptToken>  $tokens
     */
    public function __construct(
        private readonly ScriptParser $parser,
        private readonly ScriptSource $source,
        array $tokens,
    ) {
        parent::__construct($tokens, strlen($source->text));
    }

    // ----------[ Grammar ]----------

    /**
     * The statements at the cursor, up to the END or ELSE that closes them.
     *
     * @return list<ScriptNode>
     */
    public function statements(): array
    {
        $statements = [];

        $this->skipLineBreaks();

        while (! $this->isAtEnd() && ! $this->isAt(ScriptGrammarWord::End->value, ScriptGrammarWord::Else->value)) {
            foreach ($this->statementOrMistake() as $statement) {
                $statements[] = $statement;
            }

            $this->skipLineBreaks();
        }

        return $statements;
    }

    /**
     * The statement at the cursor; none after a mistake, which is kept and the rest of its line skipped.
     *
     * @return Option<ScriptNode>
     */
    private function statementOrMistake(): Option
    {
        try {
            return new Some($this->parser->statement($this));
        } catch (ScriptSyntaxError $mistake) {
            $this->keepMistake($mistake);

            $this->takeRestOfLine();

            return None::create();
        }
    }

    /**
     * Keeps a mistake, so reading goes on and every mistake of the script is listed.
     */
    public function keepMistake(ScriptSyntaxError $mistake): void
    {
        $this->mistakes[] = $mistake;
    }

    /**
     * Every mistake kept while reading, in the order they were found.
     *
     * @return list<ScriptSyntaxError>
     */
    public function mistakes(): array
    {
        return $this->mistakes;
    }

    /**
     * The condition at the cursor, which takes the rest of its line.
     */
    public function condition(): ConditionNode
    {
        return $this->parser->condition($this);
    }

    /**
     * The operand at the cursor.
     */
    public function operand(): OperandNode
    {
        return $this->parser->operand($this);
    }

    // ----------[ Questions ]----------

    /**
     * Whether the line has no more tokens.
     */
    public function isAtLineEnd(): bool
    {
        return $this->isAtEnd() || $this->isAtType(ScriptTokenType::LineBreak);
    }

    /**
     * Whether the next token is one of these keywords or symbols.
     */
    public function isAt(string ...$texts): bool
    {
        return $this->isNext(static fn (ScriptToken $token): bool => array_any($texts, $token->is(...)));
    }

    /**
     * Whether the next token is of one of these types.
     */
    public function isAtType(ScriptTokenType ...$types): bool
    {
        return $this->isNext(static fn (ScriptToken $token): bool => in_array($token->type, $types, true));
    }

    /**
     * Where the next token stands, or the end of the script.
     */
    public function here(): SourcePositionData
    {
        $end = $this->position();

        $span = $this->peek()
            ->map(static fn (ScriptToken $token): SourceSpan => $token->span())
            ->getOrElse(new SourceSpan($end, $end));

        return $this->source->positionOf($span);
    }

    /**
     * Where a token stands.
     */
    public function positionOf(ScriptToken $token): SourcePositionData
    {
        return $this->source->positionOf($token->span());
    }

    /**
     * What is written from the next token to the end of its line.
     */
    public function restOfLine(): string
    {
        return $this->source->restOfLine($this->position());
    }

    // ----------[ Tokens ]----------

    /**
     * Reads the next token, refusing one that cannot be read.
     */
    #[Override]
    public function next(): ScriptToken
    {
        if ($this->isAtType(ScriptTokenType::UnclosedText)) {
            $this->refuse(__('scripts.language.grammar.parse_cursor.next.refuse.a_text_has'));
        }

        if ($this->isAtType(ScriptTokenType::Unreadable)) {
            foreach ($this->text() as $text) {
                $reason = __('scripts.language.grammar.parse_cursor.next.refuse.means_nothing_here', ['text' => $text]);

                $this->refuse($reason);
            }
        }

        return parent::next();
    }

    /**
     * Reads the next token when it is this keyword or symbol, and says whether it was.
     */
    public function accept(string $text): bool
    {
        if (! $this->isAt($text)) {
            return false;
        }

        $this->next();

        return true;
    }

    /**
     * Reads this keyword or symbol, refusing anything else for the reason.
     */
    public function expect(string $text, string $reason): void
    {
        if (! $this->accept($text)) {
            $this->refuse($reason);
        }
    }

    /**
     * Refuses anything that is left on the line.
     */
    public function expectLineEnd(string $reason): void
    {
        if (! $this->isAtLineEnd()) {
            $this->refuse($reason);
        }
    }

    /**
     * Refuses anything that is left on the line after a condition, by its text.
     */
    public function assertConditionEnded(): void
    {
        if ($this->isAtLineEnd()) {
            return;
        }

        foreach ($this->text() as $text) {
            $this->refuse(__('scripts.language.grammar.parsers.condition.parse.refuse', ['cursor' => $text]));
        }
    }

    /**
     * Reads what is left of the line, and gives it as it was written.
     */
    public function takeRestOfLine(): string
    {
        $rest = $this->restOfLine();

        while (! $this->isAtLineEnd()) {
            parent::next();
        }

        return $rest;
    }

    /**
     * Reads the ends of lines at the cursor.
     */
    public function skipLineBreaks(): void
    {
        while ($this->isAtType(ScriptTokenType::LineBreak)) {
            parent::next();
        }
    }

    /**
     * Reads the END of what the keyword opened there, alone on its line, and gives the line it stands on.
     */
    public function close(string $keyword, SourcePositionData $opening): int
    {
        $line = $this->here()->line;

        if (! $this->isClosed()) {
            throw ScriptSyntaxError::at($opening->line, __('scripts.language.grammar.parse_cursor.close.reason', [
                'keyword' => $keyword,
            ]));
        }

        return $line;
    }

    /**
     * Whether the block ends here, with nothing behind it on the line.
     */
    private function isClosed(): bool
    {
        return $this->accept(ScriptGrammarWord::End->value) && $this->isAtLineEnd();
    }

    /**
     * Whether the next tokens are the words, such as GLOBAL SCOPE.
     */
    public function isAtWords(string $words): bool
    {
        $expected = explode(' ', $words);
        $texts = array_map(static fn (ScriptToken $token): string => $token->text, $this->upcoming(count($expected)));

        return $texts === $expected;
    }

    /**
     * Takes the name at the cursor and gives its text, refusing anything else for the reason.
     */
    public function expectName(string $reason): string
    {
        if (! $this->isAtType(ScriptTokenType::Name)) {
            $this->refuse($reason);
        }

        return $this->next()->text;
    }

    /**
     * Reads the words, one token each.
     */
    public function expectWords(string $words): void
    {
        foreach (explode(' ', $words) as $word) {
            $this->expect($word, __('scripts.language.grammar.parse_cursor.expect_words.reason', ['words' => $words]));
        }
    }

    /**
     * The text of the next token; none at the end.
     *
     * @return Option<string>
     */
    public function text(): Option
    {
        return $this->peek()->map(static fn (ScriptToken $token): string => $token->text);
    }

    // ----------[ Nesting ]----------

    /**
     * Goes one IF deeper, refusing the fifth.
     */
    public function enter(): void
    {
        $this->depth++;

        if ($this->depth > self::NESTING_LIMIT) {
            $this->refuse(__('scripts.language.grammar.parse_cursor.enter.refuse'));
        }
    }

    /**
     * Comes back out of an IF.
     */
    public function leave(): void
    {
        $this->depth--;
    }

    /**
     * Refuses the script at the next token.
     */
    #[Override]
    public function refuse(string $reason): never
    {
        throw ScriptSyntaxError::atPosition($this->here(), $reason);
    }
}
