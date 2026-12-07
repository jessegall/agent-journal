<?php

declare(strict_types=1);

namespace App\Processes\Grammar\Syntax;

use App\Processes\Dtos\HereDocument;
use App\Processes\Enums\ShellDialect;
use App\Processes\Grammar\Dtos\SourceRange;
use App\Processes\Grammar\Dtos\WordSegment;
use App\Processes\Grammar\Exceptions\ShellLineUnreadable;
use App\Shell\Enums\WordSegmentType;

/**
 * Reads expansions through their closing character, including nested shell constructs.
 */
final readonly class ShellExpansionScanner
{
    /**
     * Reads $(...), $((...)), `...`, ${...} or $NAME at the position as one expansion; a lone $ answers null.
     *
     * @throws ShellLineUnreadable
     */
    public function read(LexerCursor $cursor): WordSegment|null
    {
        $start = $cursor->position;

        if ($this->startsBacktickExpansion($cursor, $start)) {
            return $this->readBackticks($cursor, $start);
        }

        $next = $cursor->at($start + 1);

        if ($this->startsAnsiQuote($next, $cursor)) {
            return $this->readAnsiQuote($cursor, $start);
        }

        return match ($next) {
            '(' => $this->readBalanced($cursor, 'a command substitution'),
            '{' => $this->readBraced($cursor, $start),
            default => $this->readName($cursor, $start, $next),
        };
    }

    /**
     * Reads up to the parenthesis that closes the one before $contentStart, past quotes and nested parentheses; the
     * segment's text is the source inside, which the parser reads as its own line.
     *
     * @throws ShellLineUnreadable
     */
    public function readBalanced(LexerCursor $cursor, string $what): WordSegment
    {
        $start = $cursor->position;
        $contentStart = $start + 2;
        $close = $this->balancedEnd($cursor, $start, $contentStart, $what);
        $cursor->position = $close + 1;
        $text = substr($cursor->source, $contentStart, $close - $contentStart);
        $range = new SourceRange($start, $cursor->position);

        return new WordSegment(WordSegmentType::Expansion, $text, $range);
    }

    /**
     * The position of the brace that closes a ${ parameter expansion, past nested braces, quotes and substitutions.
     *
     * @throws ShellLineUnreadable
     */
    private function closingBrace(LexerCursor $cursor, int $start): int
    {
        $depth = 1;
        $index = $start + 2;
        $length = strlen($cursor->source);

        while ($index < $length) {
            $cursor->assertWithinBudget();
            $character = $cursor->source[$index];

            if ($this->isEscape($character)) {
                $index += 2;

                continue;
            }

            if ($this->startsQuote($character)) {
                $index = $this->closingQuote($cursor, $character, $index + 1, $start, 'a parameter expansion') + 1;

                continue;
            }

            if ($this->startsCommandExpansion($character, $cursor, $index)) {
                $index = $this->endOfBalanced($cursor, $index);

                continue;
            }

            $closesExpansion = $character === '}' && --$depth === 0;

            if ($closesExpansion) {
                return $index;
            }

            if ($this->isOpenBrace($character)) {
                $depth++;
            }

            $index++;
        }

        throw ShellLineUnreadable::unfinished('a parameter expansion', $start);
    }

    /**
     * The position just past the $( ) that starts at the index, read by a scan of its own so this scan keeps its place.
     *
     * @throws ShellLineUnreadable
     */
    private function endOfBalanced(LexerCursor $cursor, int $index): int
    {
        $inner = $cursor->fork();
        $inner->position = $index;
        $this->readBalanced($inner, 'a command substitution');

        return $inner->position;
    }

    /**
     * The position of the quote that closes the single or double quote at the index.
     *
     * @throws ShellLineUnreadable
     */
    private function closingQuoteOf(LexerCursor $cursor, string $quote, int $index, int $start, string $what): int
    {
        if ($this->isDoubleQuote($quote)) {
            return $this->closingQuote($cursor, '"', $index + 1, $start, $what);
        }

        $close = strpos($cursor->source, "'", $index + 1);

        if ($close === false) {
            throw ShellLineUnreadable::unfinished($what, $start);
        }

        return $close;
    }

    /**
     * The position of the quote that closes a double-quoted or backtick string, past backslash escapes.
     *
     * @throws ShellLineUnreadable
     */
    public function closingQuote(LexerCursor $cursor, string $quote, int $index, int $start, string $what): int
    {
        $position = $this->findClosingQuote($cursor->source, $quote, $index);

        return $position ?? throw ShellLineUnreadable::unfinished($what, $start);
    }

    /**
     * Whether the word at the index is exactly this keyword, standing on its own.
     */
    private function startsWord(LexerCursor $cursor, int $index, string $keyword): bool
    {
        $before = $index === 0 ? ' ' : $cursor->source[$index - 1];
        $after = $cursor->at($index + strlen($keyword));

        return substr_compare($cursor->source, $keyword, $index, strlen($keyword)) === 0
            && str_contains(" \t\n;&|(", $before) && ($after === '' || str_contains(" \t\n;", $after));
    }

    /**
     * Inside a substitution, skips a case statement up to its esac, so the closing parenthesis of each pattern does
     * not close the substitution.
     *
     * @throws ShellLineUnreadable
     */
    private function pastNestedCase(LexerCursor $cursor, int $index, int $start, string $what): int
    {
        $position = $index;
        $depth = 0;
        $length = strlen($cursor->source);

        while ($position < $length) {
            $character = $cursor->source[$position];

            if ($this->startsStringQuote($character)) {
                $position = $this->closingQuoteOf($cursor, $character, $position, $start, $what) + 1;

                continue;
            }

            if ($this->startsWord($cursor, $position, 'case')) {
                $depth++;
                $position += 4;

                continue;
            }

            $isBareEsac = $this->startsWord($cursor, $position, 'esa') === false
                && substr_compare($cursor->source, 'esac', $position, 4) === 0
                && in_array($cursor->at($position + 4), ['', ')', ' ', ';', "\n"], true)
                && str_contains(" \t\n;", $cursor->source[$position - 1] ?? ' ');

            if ($this->endsCase($cursor, $position, $isBareEsac)) {
                $depth--;
                $isOutermostCase = $depth === 0;

                if ($isOutermostCase) {
                    return $position + 4;
                }

                $position += 4;

                continue;
            }

            $position++;
        }

        throw ShellLineUnreadable::unfinished($what, $start);
    }

    /**
     * Inside a substitution, skips a here-document: its operator and delimiter, the rest of its line, and its body up
     * to the delimiter line, so quotes and parentheses in the body do not count.
     *
     * @throws ShellLineUnreadable
     */
    private function pastInputRedirect(LexerCursor $cursor, int $index, int $start, string $what): int
    {
        if ($this->startsHereString($cursor, $index)) {
            return $index + 3;
        }

        return $this->pastNestedHereDocument($cursor, $index, $start, $what);
    }

    private function pastNestedHereDocument(LexerCursor $cursor, int $index, int $start, string $what): int
    {
        $delimiterStart = $index + 2;
        $stripsTabs = $cursor->at($delimiterStart) === '-';
        $delimiterStart += $stripsTabs ? 1 : 0;
        $delimiterStart += strspn($cursor->source, " \t", $delimiterStart);
        $delimiterLength = strcspn($cursor->source, " \t\n;&|<>()", $delimiterStart);

        $delimiter = str_replace(["'", '"', '\\'], '', substr($cursor->source, $delimiterStart, $delimiterLength));

        if (! $this->hasDelimiter($delimiter)) {
            return $index + 2;
        }

        $lineEnd = strpos($cursor->source, "\n", $delimiterStart);

        if ($lineEnd === false) {
            return $delimiterStart + $delimiterLength;
        }

        $lineStart = $lineEnd + 1;
        $length = strlen($cursor->source);

        while ($lineStart <= $length) {
            $next = strpos($cursor->source, "\n", $lineStart);
            $next = $next === false ? $length : $next;
            $line = substr($cursor->source, $lineStart, $next - $lineStart);

            if ($this->matchesEndDelimiter($stripsTabs, $line, $delimiter)) {
                return $next;
            }

            if ($this->isAtSourceEnd($next, $length)) {
                break;
            }

            $lineStart = $next + 1;
        }

        throw ShellLineUnreadable::unfinished($what, $start);
    }

    private function readBackticks(LexerCursor $cursor, int $start): WordSegment
    {
        $close = $start + 1;

        while (true) {
            $close = strpos($cursor->source, '`', $close);

            if ($close === false) {
                throw ShellLineUnreadable::unfinished('a backtick substitution', $start);
            }

            if ($this->hasUnescapedClose($cursor, $close)) {
                break;
            }

            $close++;
        }

        $cursor->position = $close + 1;
        $text = substr($cursor->source, $start + 1, $close - $start - 1);

        return new WordSegment(
            WordSegmentType::Expansion,
            $text,
            new SourceRange($start, $cursor->position),
        );
    }

    private function readAnsiQuote(LexerCursor $cursor, int $start): WordSegment
    {
        $close = $this->closingQuote($cursor, "'", $start + 2, $start, 'an ANSI-C quoted string');
        $cursor->position = $close + 1;
        $quoted = substr($cursor->source, $start + 2, $close - $start - 2);
        $text = stripcslashes($quoted);

        return new WordSegment(
            WordSegmentType::SingleQuoted,
            $text,
            new SourceRange($start, $cursor->position),
        );
    }

    private function readBraced(LexerCursor $cursor, int $start): WordSegment
    {
        $nameStart = $cursor->at($start + 2);
        $zshFlags = $cursor->dialect === ShellDialect::Zsh && $nameStart === '(';

        $isNameCharacter = $zshFlags || ctype_alnum($nameStart) || str_contains('_@*#?$!-', $nameStart);

        if ($this->hasNoParameterName($nameStart, $isNameCharacter)) {
            throw ShellLineUnreadable::badSubstitution($start);
        }

        $cursor->position = $this->closingBrace($cursor, $start) + 1;
        $text = substr($cursor->source, $start, $cursor->position - $start);

        return new WordSegment(
            WordSegmentType::Expansion,
            $text,
            new SourceRange($start, $cursor->position),
        );
    }

    private function readName(LexerCursor $cursor, int $start, string $next): WordSegment|null
    {
        $nameLength = strspn(
            $cursor->source,
            'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789_',
            $start + 1,
        );

        if ($this->hasSpecialParameter($nameLength, $next)) {
            $nameLength = 1;
        }

        if ($this->hasNoParameterNameLength($nameLength)) {
            return null;
        }

        $cursor->position = $start + 1 + $nameLength;
        $text = substr($cursor->source, $start, $cursor->position - $start);

        return new WordSegment(
            WordSegmentType::Expansion,
            $text,
            new SourceRange($start, $cursor->position),
        );
    }

    private function findClosingQuote(string $source, string $quote, int $index): int|null
    {
        $position = $index;
        $length = strlen($source);

        while ($position < $length) {
            if ($this->hasEscapeAt($source, $position)) {
                $position += 2;

                continue;
            }

            if ($this->hasMatchingQuoteAt($source, $position, $quote)) {
                return $position;
            }

            $position++;
        }

        return null;
    }

    private function balancedEnd(LexerCursor $cursor, int $start, int $contentStart, string $what): int
    {
        $depth = 1;
        $index = $contentStart;
        $length = strlen($cursor->source);

        while ($index < $length) {
            $cursor->assertWithinBudget();
            $character = $cursor->source[$index];

            if ($this->isEscape($character)) {
                $index += 2;

                continue;
            }

            if ($this->startsDollarQuote($character, $cursor, $index)) {
                $index = $this->closingQuote($cursor, "'", $index + 2, $start, $what) + 1;

                continue;
            }

            if ($this->isSingleQuote($character)) {
                $close = strpos($cursor->source, "'", $index + 1);

                if ($close === false) {
                    throw ShellLineUnreadable::unfinished($what, $start);
                }

                $index = $close + 1;

                continue;
            }

            if ($this->startsExpandedQuote($character)) {
                $index = $this->closingQuote($cursor, $character, $index + 1, $start, $what) + 1;

                continue;
            }

            if ($this->startsHereDocument($character, $cursor, $index)) {
                $index = $this->pastInputRedirect($cursor, $index, $start, $what);

                continue;
            }

            if ($this->startsCase($character, $cursor, $index)) {
                $index = $this->pastNestedCase($cursor, $index, $start, $what);

                continue;
            }

            $closesExpansion = $character === ')' && --$depth === 0;

            if ($closesExpansion) {
                return $index;
            }

            if ($this->isOpenParenthesis($character)) {
                $depth++;
            }

            $index++;
        }

        throw ShellLineUnreadable::unfinished($what, $start);
    }

    /** @phpstan-assert-if-true !'' $delimiter */
    private function hasDelimiter(mixed $delimiter): bool
    {
        return ! ($delimiter === '');
    }

    private function isAtSourceEnd(int $next, int $length): bool
    {
        return $next === $length;
    }

    private function startsBacktickExpansion(\App\Processes\Grammar\Syntax\LexerCursor $cursor, int $start): bool
    {
        return $cursor->source[$start] === '`';
    }

    private function startsAnsiQuote(string $next, \App\Processes\Grammar\Syntax\LexerCursor $cursor): bool
    {
        return $next === "'" && $cursor->dialect !== ShellDialect::Sh;
    }

    private function isEscape(string $character): bool
    {
        return $character === '\\';
    }

    private function startsQuote(string $character): bool
    {
        return $character === "'" || $character === '"' || $character === '`';
    }

    private function startsCommandExpansion(
        string $character,
        \App\Processes\Grammar\Syntax\LexerCursor $cursor,
        int $index,
    ): bool
    {
        return $character === '$' && $cursor->at($index + 1) === '(';
    }

    private function isOpenBrace(string $character): bool
    {
        return $character === '{';
    }

    private function isDoubleQuote(string $quote): bool
    {
        return $quote === '"';
    }

    private function startsStringQuote(string $character): bool
    {
        return $character === "'" || $character === '"';
    }

    private function endsCase(\App\Processes\Grammar\Syntax\LexerCursor $cursor, int $position, bool $isBareEsac): bool
    {
        return $this->startsWord($cursor, $position, 'esac') || $isBareEsac;
    }

    private function startsHereString(\App\Processes\Grammar\Syntax\LexerCursor $cursor, int $index): bool
    {
        return $cursor->at($index + 2) === '<';
    }

    private function matchesEndDelimiter(bool $stripsTabs, string $line, string $delimiter): bool
    {
        return HereDocument::comparedLine($stripsTabs, $line) === $delimiter;
    }

    private function hasUnescapedClose(\App\Processes\Grammar\Syntax\LexerCursor $cursor, int $close): bool
    {
        return $cursor->source[$close - 1] !== '\\';
    }

    /** @phpstan-assert-if-false !='' $nameStart */
    private function hasNoParameterName(string $nameStart, bool $isNameCharacter): bool
    {
        return $nameStart === '' || ! $isNameCharacter;
    }

    /** @phpstan-assert-if-true !='' $next */
    private function hasSpecialParameter(int $nameLength, string $next): bool
    {
        return $nameLength === 0 && $next !== '' && str_contains('@*#?$!-0123456789', $next);
    }

    private function hasNoParameterNameLength(int $nameLength): bool
    {
        return $nameLength === 0;
    }

    private function hasEscapeAt(string $source, int $position): bool
    {
        return $source[$position] === '\\';
    }

    private function hasMatchingQuoteAt(string $source, int $position, string $quote): bool
    {
        return $source[$position] === $quote;
    }

    private function startsDollarQuote(
        string $character,
        \App\Processes\Grammar\Syntax\LexerCursor $cursor,
        int $index,
    ): bool
    {
        return $character === '$' && $cursor->at($index + 1) === "'";
    }

    private function isSingleQuote(string $character): bool
    {
        return $character === "'";
    }

    private function startsExpandedQuote(string $character): bool
    {
        return $character === '"' || $character === '`';
    }

    private function startsHereDocument(
        string $character,
        \App\Processes\Grammar\Syntax\LexerCursor $cursor,
        int $index,
    ): bool
    {
        return $character === '<' && $cursor->at($index + 1) === '<';
    }

    private function startsCase(string $character, \App\Processes\Grammar\Syntax\LexerCursor $cursor, int $index): bool
    {
        return $character === 'c' && $this->startsWord($cursor, $index, 'case');
    }

    private function isOpenParenthesis(string $character): bool
    {
        return $character === '(';
    }
}
