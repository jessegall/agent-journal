<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing;

use App\Engine\Shell\Parsing\Dtos\Argument;
use App\Engine\Shell\Parsing\Dtos\ArgumentValue;
use App\Engine\Shell\Parsing\Dtos\HereDocument;
use App\Engine\Shell\Parsing\Dtos\SourceSpan;
use App\Engine\Shell\Parsing\Enums\ArgumentValueType;
use App\Engine\Shell\Parsing\Enums\Operator;
use App\Engine\Shell\Parsing\Enums\RedirectType;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Parsing\Exceptions\LineRefused;
use App\Engine\Shell\Parsing\Lexing\Dtos\WaitingHereDocument;
use App\Engine\Shell\Parsing\Lexing\Tokens\ArgumentToken;
use App\Engine\Shell\Parsing\Lexing\Tokens\HereDocumentBodyToken;
use App\Engine\Shell\Parsing\Lexing\Tokens\OperatorToken;
use App\Engine\Shell\Parsing\Lexing\Tokens\RedirectToken;
use App\Engine\Shell\Parsing\Lexing\Tokens\Token;
use PhpOption\None;

/**
 * The line being lexed: its text, the cursor and the here documents waiting for their body. One is made for each
 * range that is lexed and is never shared.
 */
final class LexingCursor
{
    private const string BLANKS = " \t";

    /**
     * The characters an argument ends at.
     */
    public const string BOUNDARIES = " \t\n;&|()<>";

    /**
     * @var list<WaitingHereDocument>
     */
    private array $waitingBodies = [];

    private int $position;

    private readonly int $end;

    public function __construct(
        private readonly ShellLexer $lexer,
        public readonly string $source,
        public readonly ShellDialect $dialect,
        int $start = 0,
        int|null $end = null,
    ) {
        $this->position = $start;
        $this->end = $end ?? strlen($source);
    }

    /**
     * A source over a range of the same line, such as a here document body or the inside of backticks.
     */
    public function range(int $start, int $end): self
    {
        return new self($this->lexer, $this->source, $this->dialect, $start, $end);
    }

    // ----------[ Tokens ]----------

    /**
     * The tokens from the cursor to the end of the range.
     *
     * @return list<Token>
     */
    public function readRange(): array
    {
        return $this->readUntil(new RangeEnd());
    }

    /**
     * The tokens from the cursor up to the parenthesis that closes a substitution, which is read but not given,
     * refusing the line when it never closes.
     *
     * @return list<Token>
     */
    public function readUntilClosingParenthesis(int $opening): array
    {
        return $this->readUntil(new ClosingParenthesis($opening));
    }

    /**
     * Reads a substitution whose two opening characters are at the cursor, with the tokens of the commands it runs.
     */
    public function readSubstitution(ArgumentValueType $type): ArgumentValue
    {
        $start = $this->position;
        $this->advance(2);
        $tokens = $this->readUntilClosingParenthesis($start);

        return $this->valueFrom($start, $type, [], $tokens);
    }

    // ----------[ Characters ]----------

    /**
     * The offset of the cursor in the line.
     */
    public function position(): int
    {
        return $this->position;
    }

    /**
     * Whether the cursor is at the end of the range.
     */
    public function isAtEnd(): bool
    {
        return $this->position >= $this->end;
    }

    /**
     * The character at the cursor, or the one so many after it; empty past the end.
     */
    public function peek(int $ahead = 0): string
    {
        $offset = $this->position + $ahead;

        if ($this->isPastEnd($offset)) {
            return '';
        }

        return $this->source[$offset];
    }

    /**
     * Whether the text at the cursor starts with these characters.
     */
    public function startsWith(string $text): bool
    {
        $length = strlen($text);
        $fitsInRange = $this->position + $length <= $this->end;

        return $fitsInRange && substr_compare($this->source, $text, $this->position, $length) === 0;
    }

    /**
     * The text from the cursor to the end of the range.
     */
    public function rest(): string
    {
        return substr($this->source, $this->position, $this->end - $this->position);
    }

    /**
     * The offset of the end of the line the cursor is on: its newline, or the end of the range.
     */
    public function lineEnd(): int
    {
        $newline = strpos($this->source, "\n", $this->position);

        if ($this->isOutsideRange($newline)) {
            return $this->end;
        }

        return $newline;
    }

    /**
     * Moves the cursor on by so many characters.
     */
    public function advance(int $count = 1): void
    {
        $this->position = min($this->position + $count, $this->end);
    }

    /**
     * Moves the cursor to an offset of the line.
     */
    public function moveTo(int $position): void
    {
        $this->position = min($position, $this->end);
    }

    /**
     * The span from an offset up to the cursor.
     */
    public function spanFrom(int $start): SourceSpan
    {
        return new SourceSpan($start, $this->position);
    }

    /**
     * The value read from an offset up to the cursor, its text the line's text there.
     *
     * @param  list<ArgumentValue>  $values
     * @param  list<Token>  $tokens
     * @return ArgumentValue
     */
    public function valueFrom(
        int $start,
        ArgumentValueType $type,
        array $values = [],
        array $tokens = [],
    ): ArgumentValue {
        $span = $this->spanFrom($start);
        $text = $span->slice($this->source);

        return ArgumentValue::from([
            'type' => $type,
            'span' => $span,
            'text' => $text,
            'values' => $values,
            'tokens' => $tokens,
        ]);
    }

    /**
     * Moves the cursor past a bracket that opens at it and everything up to the bracket that closes it, nested ones
     * included, refusing the line at the start when it never closes.
     */
    public function skipBracketed(string $opening, string $closing, int $start, string $reason): void
    {
        $depth = 0;

        do {
            $depth += match ($this->peek()) {
                $opening => 1,
                $closing => -1,
                default => 0,
            };

            $this->advanceOrRefuse(1, $start, $reason);
        } while ($depth > 0);
    }

    /**
     * Moves the cursor to the next closing character, past escaped ones when backslashes escape, refusing the line at
     * the start when there is none.
     */
    public function skipToClosing(string $closing, bool $hasEscapes, int $start, string $reason): void
    {
        while ($this->peek() !== $closing) {
            $isEscape = $hasEscapes && $this->peek() === '\\';
            $count = $isEscape ? 2 : 1;
            $this->advanceOrRefuse($count, $start, $reason);
        }
    }

    /**
     * Moves the cursor past every character that is not one of these.
     */
    public function skipUntilAny(string $stops): void
    {
        while (! $this->isAtEnd() && ! str_contains($stops, $this->peek())) {
            $this->advance();
        }
    }

    /**
     * Moves the cursor past blanks and line continuations.
     */
    public function skipBlanks(): void
    {
        while ($this->isAtBlank() || $this->startsWith("\\\n")) {
            $count = $this->isAtBlank() ? 1 : 2;
            $this->advance($count);
        }
    }

    /**
     * Whether an argument ends at the cursor: at the end, a blank, a newline or an operator character.
     */
    public function isAtBoundary(): bool
    {
        return $this->isAtEnd() || str_contains(self::BOUNDARIES, $this->peek());
    }

    /**
     * Whether a process substitution, <( or >(, starts at the cursor in a shell that has them.
     */
    public function startsProcessSubstitution(): bool
    {
        $opens = $this->startsWith('<(') || $this->startsWith('>(');

        return $opens && $this->dialect->hasProcessSubstitution();
    }

    /**
     * Whether here documents wait for their body.
     */
    public function hasWaitingBodies(): bool
    {
        return $this->waitingBodies !== [];
    }

    /**
     * The here documents waiting for their body, in the order they were opened, which no longer wait after this.
     *
     * @return list<WaitingHereDocument>
     */
    public function takeWaitingBodies(): array
    {
        $waiting = $this->waitingBodies;
        $this->waitingBodies = [];

        return $waiting;
    }

    /**
     * Refuses the line when a here document still waits for its body at the end.
     */
    public function assertNoBodyWaits(): void
    {
        foreach ($this->waitingBodies as $waiting) {
            throw LineRefused::invalid($waiting->redirectPosition, 'The here document opened here has no body.');
        }
    }

    /**
     * Refuses the line as invalid at an offset.
     */
    public function refuse(int $position, string $reason): never
    {
        throw LineRefused::invalid($position, $reason);
    }

    // ----------[ Internals ]----------

    /**
     * Notes a here document whose body starts after the next newline.
     */
    private function awaitBody(HereDocument $hereDocument, int $redirectPosition): void
    {
        $this->waitingBodies[] = WaitingHereDocument::from([
            'hereDocument' => $hereDocument,
            'redirectPosition' => $redirectPosition,
        ]);
    }

    /**
     * The tokens from the cursor up to where the list ends, here document redirects given their bodies.
     *
     * @return list<Token>
     */
    private function readUntil(TokenListEnd $end): array
    {
        $tokens = [];

        while ($this->hasTokenLeft()) {
            $read = $this->readTokensAt($tokens);

            if ($end->isReachedBy($read[0])) {
                return $this->withBodies($tokens);
            }

            array_push($tokens, ...$read);
        }

        $end->assertCanEndAt($this);

        return $this->withBodies($tokens);
    }

    /**
     * Whether a token is left in the range, once the blanks before it are skipped.
     */
    private function hasTokenLeft(): bool
    {
        $this->skipBlanks();

        return ! $this->isAtEnd();
    }

    /**
     * Reads the token at the cursor, and after a newline the bodies of the here documents waiting for it.
     *
     * @param  list<Token>  $previous
     * @return non-empty-list<Token>
     */
    private function readTokensAt(array $previous): array
    {
        $token = $this->lexer->readToken($this);
        $this->noteHereDocumentDelimiter($previous, $token);

        if ($this->startsWaitingBodies($token)) {
            return [
                $token,
                ...$this->lexer->readBodies($this),
            ];
        }

        return [
            $token,
        ];
    }

    /**
     * Notes the here document an argument right after << or <<- delimits, so its body is read after the next newline.
     *
     * @param  list<Token>  $previous
     */
    private function noteHereDocumentDelimiter(array $previous, Token $token): void
    {
        $redirect = end($previous);

        if (! $token instanceof ArgumentToken) {
            return;
        }

        if ($this->opensHereDocument($redirect)) {
            $this->awaitBodyOf($redirect, $token->argument);
        }
    }

    /**
     * Notes the here document a redirect opens with this delimiter.
     */
    private function awaitBodyOf(RedirectToken $redirect, Argument $delimiterArgument): void
    {
        $text = $delimiterArgument->span->slice($this->source);
        $delimiter = $delimiterArgument->literal()->getOrElse($text);
        $stripsTabs = $redirect->type === RedirectType::HereDocumentStrippingTabs;
        $isQuoted = $delimiterArgument->isQuoted();

        $hereDocument = HereDocument::from([
            'delimiter' => $delimiter,
            'isQuoted' => $isQuoted,
            'stripsTabs' => $stripsTabs,
            'body' => None::create(),
            'bodyArgument' => None::create(),
        ]);

        $redirectSpan = $redirect->span();
        $this->awaitBody($hereDocument, $redirectSpan->start);
    }

    /**
     * The tokens with each here document redirect given the body read for it, in the order they were opened.
     *
     * @param  list<Token>  $tokens
     * @return list<Token>
     */
    private function withBodies(array $tokens): array
    {
        $redirectIndexes = array_keys(array_filter($tokens, $this->opensHereDocument(...)));
        $bodies = $this->hereDocumentBodiesOf($tokens);

        foreach ($bodies as $order => $body) {
            $index = $redirectIndexes[$order];
            $tokens[$index] = $this->withBody($tokens[$index], $body);
        }

        return array_values($tokens);
    }

    /**
     * Whether the token is a newline after which here documents wait for their body.
     */
    private function startsWaitingBodies(Token $token): bool
    {
        $isNewline = $token instanceof OperatorToken && $token->operator === Operator::Newline;

        return $isNewline && $this->hasWaitingBodies();
    }

    /**
     * Whether the token is a redirect that opens a here document.
     *
     * @phpstan-assert-if-true RedirectToken $token
     *
     * @return bool
     */
    private function opensHereDocument(Token|false $token): bool
    {
        return $token instanceof RedirectToken && $token->type->opensHereDocument();
    }

    /**
     * The here document bodies among the tokens, in order.
     *
     * @param  list<Token>  $tokens
     * @return list<HereDocumentBodyToken>
     */
    private function hereDocumentBodiesOf(array $tokens): array
    {
        $bodies = [];

        foreach ($tokens as $token) {
            if ($token instanceof HereDocumentBodyToken) {
                $bodies[] = $token;
            }
        }

        return $bodies;
    }

    /**
     * The redirect given the here document its body was read for.
     */
    private function withBody(Token $redirect, HereDocumentBodyToken $body): Token
    {
        if (! $redirect instanceof RedirectToken) {
            return $redirect;
        }

        return $redirect->withHereDocument($body->hereDocument);
    }

    /**
     * Moves the cursor on, refusing the line at the start when the range has ended.
     */
    private function advanceOrRefuse(int $count, int $start, string $reason): void
    {
        if ($this->isAtEnd()) {
            $this->refuse($start, $reason);
        }

        $this->advance($count);
    }

    /**
     * Whether the offset lies at or past the end of the range.
     */
    private function isPastEnd(int $offset): bool
    {
        return $offset >= $this->end;
    }

    /**
     * Whether the cursor is at a space or a tab.
     */
    private function isAtBlank(): bool
    {
        return ! $this->isAtEnd() && str_contains(self::BLANKS, $this->peek());
    }

    /**
     * Whether no newline was found inside the range.
     *
     * @phpstan-assert-if-false !=false $newline
     *
     * @return bool
     */
    private function isOutsideRange(int|false $newline): bool
    {
        return $newline === false || $newline > $this->end;
    }
}
