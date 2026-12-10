<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Syntax;

use App\Deprecated\Processes\Dtos\Word;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Processes\Grammar\Dtos\SourceRange;
use App\Deprecated\Processes\Grammar\Dtos\WordSegment;
use App\Deprecated\Processes\Grammar\Exceptions\ShellLineUnreadable;
use App\Deprecated\Processes\Support\Syntax\WordBuilder;
use App\Deprecated\Shell\Enums\TokenType;
use App\Deprecated\Shell\Enums\WordSegmentType;
use App\Deprecated\Processes\Grammar\Syntax\ShellExpansionScanner;
use App\Deprecated\Processes\Grammar\Syntax\LexerCursor;
use App\Deprecated\Processes\Grammar\Syntax\Token;

/**
 * Reads one shell word, preserving its quoting, escapes and expansions.
 *
 * @deprecated
 */
final readonly class ShellWordScanner
{
    private const string WORD_ENDS = " \t\n;&|<>()";

    public function __construct(private ShellExpansionScanner $expansions) {}

    public function read(LexerCursor $cursor): void
    {
        $start = $cursor->position;

        if ($this->startsExtendedTest($cursor, $start)) {
            $this->readConditionalExpression($cursor, $start);

            return;
        }

        $word = $this->readWord($cursor);

        $this->appendWord($cursor, $word, $start);
    }

    /**
     * Reads one word up to an unquoted separator, as its segments in order.
     *
     * @throws ShellLineUnreadable
     */
    private function readWord(LexerCursor $cursor): Word
    {
        $start = $cursor->position;
        $word = new WordBuilder();
        $length = strlen($cursor->source);
        $extended = $cursor->dialect !== ShellDialect::Sh;

        while ($cursor->position < $length) {
            $cursor->assertWithinBudget();
            $character = $cursor->source[$cursor->position];

            if ($this->startsProcessSubstitution($extended, $character, $cursor, $start)) {
                $readBalanced = $this->expansions->readBalanced($cursor, 'a process substitution');

                $word->add(
                    $cursor->position,
                    $readBalanced,
                );

                continue;
            }

            if ($this->endsWord($character)) {
                break;
            }

            match (true) {
                $character === '\\' => $this->readEscape($cursor, $word),
                $character === "'" => $word->add($cursor->position, $this->readSingleQuoted($cursor)),
                $character === '"' => $word->add($cursor->position, ...$this->readDoubleQuoted($cursor)),
                $character === '$' || $character === '`' => $this->readExpansionOrDollar($cursor, $word, $character),
                default => $word->addCharacter($character, $cursor->position++),
            };
        }

        return $word->word(new SourceRange($start, $cursor->position));
    }

    /**
     * Reads a backslash and the character it escapes, or skips a backslash-newline, which only continues the line.
     */
    private function readEscape(LexerCursor $cursor, WordBuilder $word): void
    {
        if ($this->hasEscapedNewline($cursor)) {
            $cursor->position += 2;

            return;
        }

        $escapeStart = $cursor->position;
        $cursor->position += min(2, strlen($cursor->source) - $cursor->position);

        $text = substr($cursor->source, $escapeStart + 1, $cursor->position - $escapeStart - 1);

        $word->add(
            $escapeStart,
            new WordSegment(
                WordSegmentType::Escaped,
                $text,
                new SourceRange($escapeStart, $cursor->position),
            ),
        );
    }

    /**
     * @throws ShellLineUnreadable
     */
    private function readSingleQuoted(LexerCursor $cursor): WordSegment
    {
        $close = strpos($cursor->source, "'", $cursor->position + 1);

        if ($close === false) {
            throw ShellLineUnreadable::unfinished('a single-quoted string', $cursor->position);
        }

        $text = substr($cursor->source, $cursor->position + 1, $close - $cursor->position - 1);

        $segment = new WordSegment(
            WordSegmentType::SingleQuoted,
            $text,
            new SourceRange($cursor->position, $close + 1),
        );

        $cursor->position = $close + 1;

        return $segment;
    }

    /**
     * Reads the expansion a $ or backtick starts; a $ that starts none is a plain character of the word.
     *
     * @throws ShellLineUnreadable
     */
    private function readExpansionOrDollar(LexerCursor $cursor, WordBuilder $word, string $character): void
    {
        $expansion = $this->expansions->read($cursor);

        if ($expansion === null) {
            $word->addCharacter($character, $cursor->position++);

            return;
        }

        $word->add($expansion->range->start, $expansion);
    }

    /**
     * Reads [[ ... ]] as one literal word, including operators and parentheses inside the test.
     *
     * @throws ShellLineUnreadable
     */
    private function readConditionalExpression(LexerCursor $cursor, int $start): void
    {
        $index = $start + 3;
        $length = strlen($cursor->source);

        while ($index < $length) {
            $cursor->assertWithinBudget();
            $character = $cursor->source[$index];

            if ($this->isEscape($character)) {
                $index += 2;

                continue;
            }

            if ($this->isSingleQuote($character)) {
                $close = strpos($cursor->source, "'", $index + 1);

                if ($close === false) {
                    throw ShellLineUnreadable::unfinished('a single-quoted string', $index);
                }

                $index = $close + 1;

                continue;
            }

            if ($this->startsExpandedQuote($character)) {
                $close = $this->expansions->closingQuote($cursor, $character, $index + 1, $index, 'a quoted string');
                $index = $close + 1;

                continue;
            }

            $closes = $character === ']' && $cursor->at($index + 1) === ']' && in_array(
                $cursor->source[$index - 1],
                [' ', "\t"],
                true,
            )
                && in_array($cursor->at($index + 2), ['', ' ', "\t", "\n", ';', '&', '|', ')'], true);

            if ($closes) {
                $cursor->emitLiteralWord($start, $index + 2);

                return;
            }

            $index++;
        }

        throw ShellLineUnreadable::unfinished('a [[ ]] test', $start);
    }

    /**
     * Reads a double-quoted string as quoted text pieces and the expansions between them; "" is one empty piece.
     *
     * @return list<WordSegment>
     *
     * @throws ShellLineUnreadable
     */
    private function readDoubleQuoted(LexerCursor $cursor): array
    {
        $open = $cursor->position;
        $cursor->position++;
        $segments = [];
        $text = '';
        $textStart = $cursor->position;
        $length = strlen($cursor->source);

        while (true) {
            $cursor->assertWithinBudget();

            if ($this->hasReachedWordEnd($cursor, $length)) {
                throw ShellLineUnreadable::unfinished('a double-quoted string', $open);
            }

            $character = $cursor->source[$cursor->position];

            if ($this->isDoubleQuote($character)) {
                break;
            }

            $next = $cursor->at($cursor->position + 1);

            if ($this->escapesInDoubleQuote($character, $next)) {
                if ($this->isNotNewline($next)) {
                    $text .= $next;
                }

                $cursor->position += 2;

                continue;
            }

            $expansion = $this->quotedExpansionAt($cursor, $character, $next);

            if ($expansion !== null) {
                if ($this->hasText($text)) {
                    $segments[] = new WordSegment(
                        WordSegmentType::DoubleQuoted,
                        $text,
                        new SourceRange($textStart, $expansion->range->start),
                    );
                }

                $segments[] = $expansion;
                $text = '';
                $textStart = $cursor->position;

                continue;
            }

            $text .= $character;
            $cursor->position++;
        }

        if ($this->needsLiteralSegment($text, $segments)) {
            $segments[] = new WordSegment(
                WordSegmentType::DoubleQuoted,
                $text,
                new SourceRange($segments === [] ? $open : $textStart, $cursor->position + 1),
            );
        }

        $cursor->position++;

        return $segments;
    }

    /**
     * The expansion a double-quoted word holds at the cursor; none where the character starts none or a lone $ stands.
     *
     * @throws ShellLineUnreadable
     */
    private function quotedExpansionAt(LexerCursor $cursor, string $character, string $next): WordSegment|null
    {
        if ($this->hasNoExpansion($character, $next)) {
            return null;
        }

        return $this->expansions->read($cursor);
    }

    private function appendWord(LexerCursor $cursor, Word $word, int $start): void
    {
        $tokens = $cursor->tokens();
        $cursor->hereDocuments->takeDelimiter(count($tokens) - 1);

        $literal = $word->literal();
        $isPlain = count($word->segments) === 1 && $word->segments[0]->type === WordSegmentType::Literal;

        $type = match (true) {
            $isPlain && $literal === '{' => TokenType::OpenBrace,
            $isPlain && $literal === '}' => TokenType::CloseBrace,
            default => TokenType::Word,
        };

        $cursor->append(new Token($type, new SourceRange($start, $cursor->position), word: $word));
    }

    /** @phpstan-assert-if-true !'' $text */
    private function hasText(string $text): bool
    {
        return $text !== '';
    }

    private function hasReachedWordEnd(LexerCursor $cursor, int $length): bool
    {
        return $cursor->position >= $length;
    }

    private function startsExtendedTest(LexerCursor $cursor, int $start): bool
    {
        return substr($cursor->source, $start, 3) === '[[ '
            && $cursor->dialect !== ShellDialect::Sh
            && $cursor->isAtCommandStart();
    }

    private function startsProcessSubstitution(
        bool $isExtended,
        string $character,
        LexerCursor $cursor,
        int $start,
    ): bool {
        return $isExtended
            && ($character === '<' || $character === '>')
            && $cursor->at($cursor->position + 1) === '('
            && $cursor->position === $start;
    }

    private function endsWord(string $character): bool
    {
        return str_contains(self::WORD_ENDS, $character);
    }

    private function hasEscapedNewline(LexerCursor $cursor): bool
    {
        return $cursor->at($cursor->position + 1) === "\n";
    }

    private function isEscape(string $character): bool
    {
        return $character === '\\';
    }

    private function isSingleQuote(string $character): bool
    {
        return $character === "'";
    }

    private function startsExpandedQuote(string $character): bool
    {
        return $character === '"' || $character === '`';
    }

    private function isDoubleQuote(string $character): bool
    {
        return $character === '"';
    }

    private function escapesInDoubleQuote(string $character, string $next): bool
    {
        return $character === '\\' && in_array($next, ['$', '`', '"', '\\', "\n"], true);
    }

    private function isNotNewline(mixed $next): bool
    {
        return $next !== "\n";
    }

    /**
     * @param  array<array-key, mixed>  $segments
     *
     * @phpstan-assert-if-false ='' $text
     * @phpstan-assert-if-false !=array{} $segments
     */
    private function needsLiteralSegment(string $text, array $segments): bool
    {
        return $text !== '' || $segments === [];
    }

    private function hasNoExpansion(string $character, string $next): bool
    {
        return $character !== '`' && ($character !== '$' || $next === "'");
    }
}
