<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes\Lexing;

use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Processes\Dtos\HereDocument;
use App\Deprecated\Processes\Dtos\WaitingHereDocument;
use App\Deprecated\Processes\Dtos\Word;
use App\Deprecated\Processes\Grammar\Dtos\SourceRange;
use App\Deprecated\Processes\Grammar\Dtos\WordSegment;
use App\Deprecated\Processes\Grammar\Exceptions\ShellLineUnreadable;
use App\Deprecated\Processes\Grammar\Syntax\LexerCursor;
use App\Deprecated\Processes\Grammar\Syntax\ShellExpansionScanner;
use App\Deprecated\Processes\Grammar\Syntax\Token;
use App\Deprecated\Shell\Enums\TokenType;
use App\Deprecated\Shell\Enums\WordSegmentType;

/**
 * Reads every body waiting after its delimiter word, in operator order.
 *
 * @deprecated
 */
final readonly class ReadHereDocumentBody implements Pipe
{
    public function __construct(private ShellExpansionScanner $expansions) {}

    /**
     * Reads the bodies of the here-documents named on the line just ended, in order, each up to its delimiter line.
     *
     * @throws ShellLineUnreadable
     */
    public function handle(LexerCursor $cursor): LexerCursor
    {
        if (! $cursor->hereDocuments->hasWaiting()) {
            return $cursor;
        }

        $tokens = $cursor->tokens();

        foreach ($cursor->hereDocuments->takeWaiting() as $waiting) {
            $this->appendBody($cursor, $tokens, $waiting);
        }

        return $cursor;
    }

    /**
     * Reads substitutions on a fork so the main cursor keeps its place after the delimiter.
     */
    private function substitutionsIn(LexerCursor $cursor, SourceRange $body): Word
    {
        $segments = [];
        $cursor->position = $body->start;

        while ($cursor->position < $body->end) {
            $character = $cursor->source[$cursor->position];

            if ($this->isEscape($character)) {
                $cursor->position += 2;

                continue;
            }

            $expansion = $this->substitutionAt($cursor, $character);

            if ($expansion !== null) {
                $segments[] = $expansion;

                continue;
            }

            $cursor->position++;
        }

        return new Word($segments, $body);
    }

    /**
     * The command substitution a here-document body holds at the cursor; none where the character starts none.
     *
     * @throws ShellLineUnreadable
     */
    private function substitutionAt(LexerCursor $cursor, string $character): WordSegment|null
    {
        if ($this->hasNoCommandSubstitution($character, $cursor)) {
            return null;
        }

        return $this->expansions->read($cursor);
    }

    private function word(bool $isQuoted, LexerCursor $cursor, SourceRange $body): Word|null
    {
        if ($isQuoted) {
            return null;
        }

        return $this->substitutionsIn($cursor->fork(), $body);
    }

    /** @param list<Token> $tokens */
    private function appendBody(LexerCursor $cursor, array $tokens, WaitingHereDocument $waiting): void
    {
        $redirectIndex = $waiting->redirect;
        $stripsTabs = $waiting->stripsTabs;

        $delimiterWord = $tokens[$redirectIndex + 1]->word ?? throw ShellLineUnreadable::unfinished(
            'a here-document without a delimiter',
            $tokens[$redirectIndex]->range->start,
        );

        $isQuoted = array_any(
            $delimiterWord->segments,
            fn (WordSegment $segment) => $segment->type !== WordSegmentType::Literal,
        );

        $segmentTexts = array_map(fn (WordSegment $segment) => $segment->text, $delimiterWord->segments);
        $delimiter = implode('', $segmentTexts);

        $bodyStart = $cursor->position;
        $lineStart = $cursor->position;
        $found = false;
        $bodyEnd = $lineStart;
        $length = strlen($cursor->source);

        while ($lineStart <= $length) {
            $cursor->assertWithinBudget();
            $lineEnd = strpos($cursor->source, "\n", $lineStart);
            $lineEnd = $lineEnd === false ? $length : $lineEnd;
            $line = substr($cursor->source, $lineStart, $lineEnd - $lineStart);

            if ($this->matchesEndDelimiter($stripsTabs, $line, $delimiter)) {
                $found = true;
                $bodyEnd = $lineStart;
                $cursor->position = min($lineEnd + 1, $length);

                break;
            }

            if ($this->endsAtSourceEnd($lineEnd, $length)) {
                break;
            }

            $lineStart = $lineEnd + 1;
        }

        if (! $found) {
            throw ShellLineUnreadable::unfinished(
                "the here-document ended by {$delimiter}",
                $tokens[$redirectIndex]->range->start,
            );
        }

        $body = new SourceRange($bodyStart, $bodyEnd);

        $word = $this->word($isQuoted, $cursor, $body);

        $cursor->append(new Token(
            TokenType::HereDocumentBody,
            $body,
            word: $word,
            hereDocument: new HereDocument($delimiter, $isQuoted, $stripsTabs, $body),
        ));
    }

    private function endsAtSourceEnd(int $lineEnd, int $length): bool
    {
        return $lineEnd === $length;
    }

    private function isEscape(string $character): bool
    {
        return $character === '\\';
    }

    private function hasNoCommandSubstitution(
        string $character,
        LexerCursor $cursor,
    ): bool {
        return $character !== '`' && ($character !== '$' || $cursor->at($cursor->position + 1) !== '(');
    }

    private function matchesEndDelimiter(bool $stripsTabs, string $line, string $delimiter): bool
    {
        return HereDocument::comparedLine($stripsTabs, $line) === $delimiter;
    }
}
