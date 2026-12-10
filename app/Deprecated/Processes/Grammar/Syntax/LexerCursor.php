<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Syntax;

use App\Deprecated\Processes\Dtos\Word;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Processes\Grammar\Dtos\SourceRange;
use App\Deprecated\Processes\Grammar\Dtos\WordSegment;
use App\Deprecated\Processes\Grammar\Exceptions\ShellLineUnreadable;
use App\Deprecated\Shell\Enums\AnalysisLimit;
use App\Deprecated\Shell\Enums\RedirectType;
use App\Deprecated\Shell\Enums\TokenType;
use App\Deprecated\Shell\Enums\WordSegmentType;
use PhpOption\Option;
use App\Deprecated\Processes\Grammar\Syntax\HereDocumentQueue;
use App\Deprecated\Processes\Grammar\Syntax\TimeBudget;
use App\Deprecated\Processes\Grammar\Syntax\Token;

/**
 * The source position, emitted tokens and pending here-documents of one scan.
 *
 * @deprecated
 */
final class LexerCursor
{
    private const array OPERATORS = [
        '&' => [
            '&&' => TokenType::AndIf,
            '&' => TokenType::Background,
        ],
        '|' => [
            '||' => TokenType::OrIf,
            '|' => TokenType::Pipe,
        ],
        ';' => [';' => TokenType::Semicolon],
        '!' => ['!' => TokenType::Bang],
        '(' => ['(' => TokenType::OpenParenthesis],
        ')' => [')' => TokenType::CloseParenthesis],
    ];

    private const array EXTENDED_OPERATORS = [
        '&' => [
            '&>>' => TokenType::Redirect,
            '&>' => TokenType::Redirect,
        ],
        '|' => ['|&' => TokenType::PipeBoth],
    ];

    public int $position = 0;

    public readonly HereDocumentQueue $hereDocuments;

    /**
     * @var list<Token>
     */
    private array $tokens = [];

    private int $steps = 0;

    public function __construct(
        public readonly string $source,
        public readonly ShellDialect $dialect,
        private readonly TimeBudget $budget,
    ) {
        $this->hereDocuments = new HereDocumentQueue();
    }

    public function fork(): self
    {
        return new self($this->source, $this->dialect, $this->budget);
    }

    public function hasBytes(): bool
    {
        return $this->position < strlen($this->source);
    }

    public function current(): string
    {
        return $this->at($this->position);
    }

    public function append(Token $token): void
    {
        $this->tokens[] = $token;
    }

    /**
     * @return list<Token>
     */
    public function tokens(): array
    {
        return $this->tokens;
    }

    /**
     * Whether a command could start here: at the start of the line or after an operator that ends or joins commands.
     */
    public function isAtCommandStart(): bool
    {
        $last = $this->tokens[array_key_last($this->tokens) ?? -1] ?? null;

        return $last === null || in_array(
            $last->type,
            [
                TokenType::Newline,
                TokenType::Semicolon,
                TokenType::Background,
                TokenType::AndIf,
                TokenType::OrIf,
                TokenType::Pipe,
                TokenType::PipeBoth,
                TokenType::Bang,
                TokenType::OpenParenthesis,
                TokenType::OpenBrace,
            ],
            true,
        );
    }

    /**
     * The source from the start up to the end as one literal word, read on from the end.
     */
    public function emitLiteralWord(int $start, int $end): void
    {
        $this->position = $end;
        $range = new SourceRange($start, $end);
        $text = substr($this->source, $start, $end - $start);

        $this->tokens[] = new Token(
            TokenType::Word,
            $range,
            word: new Word([new WordSegment(WordSegmentType::Literal, $text, $range)], $range),
        );
    }

    public function emit(TokenType $type, int $start, int $end): void
    {
        $this->tokens[] = new Token($type, new SourceRange($start, $end));
    }

    public function at(int $index): string
    {
        if (! $this->hasCharacterAt($index)) {
            return '';
        }

        return $this->source[$index];
    }

    /**
     * @throws ShellLineUnreadable
     */
    public function assertWithinBudget(): void
    {
        $isBudgetCheckpoint = $this->steps++ % 256 === 0;

        if (! $isBudgetCheckpoint) {
            return;
        }

        if ($this->budget->isSpent()) {
            throw ShellLineUnreadable::pastLimit(AnalysisLimit::Milliseconds, $this->position);
        }
    }

    /**
     * Reads an operator or a redirect at the position; answers false when a word starts here instead.
     */
    public function readOperator(): bool
    {
        $start = $this->position;
        $extended = $this->dialect !== ShellDialect::Sh;
        $digits = strspn($this->source, '0123456789', $start);

        if ($this->startsRedirect($start, $digits, $extended)) {
            return $this->readRedirect($start, $digits);
        }

        if ($this->hasDescriptorDigits($digits)) {
            return false;
        }

        return $this->readBareOperator($start, $extended);
    }

    private function readNamedOperator(int $start, bool $isExtended): bool
    {
        $first = $this->source[$start];

        foreach ($this->operators($first, $isExtended) as $text => $type) {
            $length = strlen($text);

            if (! $this->hasOperatorAt($text, $start, $length)) {
                continue;
            }

            if ($this->hasNonOperatorBang($type)) {
                return false;
            }

            $this->position += $length;

            if ($type === TokenType::Redirect) {
                $redirect = $text === '&>>' ? RedirectType::Append : RedirectType::Output;
                $this->emitRedirect($redirect, 1, $start);

                return true;
            }

            $this->emit($type, $start, $this->position);

            return true;
        }

        return false;
    }

    private function isNegation(): bool
    {
        return $this->isAtCommandStart() && in_array($this->at($this->position + 1), [' ', "\t", "\n", ''], true);
    }

    /**
     * @return array<string, TokenType>
     */
    private function operators(string $first, bool $isExtended): array
    {
        $operators = Option::fromArraysValue(self::OPERATORS, $first)->getOrElse([]);

        if (! $isExtended) {
            return $operators;
        }

        return Option::fromArraysValue(self::EXTENDED_OPERATORS, $first)->getOrElse([]) + $operators;
    }

    private function readRedirect(int $start, int $digits): bool
    {
        $this->position = $start + $digits;
        $descriptor = $this->descriptor($digits, $start);
        $extended = $this->dialect !== ShellDialect::Sh;

        $forms = [
            '<<<' => $extended ? RedirectType::HereString : null,
            '<<-' => RedirectType::HereDocument,
            '<<' => RedirectType::HereDocument,
            '<>' => RedirectType::ReadWrite,
            '<&' => RedirectType::DuplicateInput,
            '<' => RedirectType::Input,
            '>>' => RedirectType::Append,
            '>|' => RedirectType::Clobber,
            '>&' => RedirectType::DuplicateOutput,
            '>' => RedirectType::Output,
        ];

        foreach ($forms as $text => $type) {
            if ($type === null) {
                continue;
            }

            $length = strlen($text);

            if (! $this->hasOperatorAt($text, $this->position, $length)) {
                continue;
            }

            $this->position += $length;

            if ($this->closesDescriptor($type)) {
                $this->position++;
                $type = RedirectType::Close;
            }

            $this->emitRedirect($type, $descriptor ?? ($text[0] === '<' ? 0 : 1), $start);

            if ($type === RedirectType::HereDocument) {
                $this->hereDocuments->expectDelimiter($text === '<<-');
            }

            return true;
        }

        return false;
    }

    /**
     * Reads (( ... )) up to its closing parentheses as one literal word, so nothing inside, such as <<, is lexed as
     * shell syntax; the grammar names it an unsupported arithmetic command.
     *
     * @throws ShellLineUnreadable
     */
    private function readArithmeticCommand(int $start): void
    {
        $depth = 0;
        $length = strlen($this->source);

        for ($index = $start; $index < $length; $index++) {
            $this->assertWithinBudget();
            $character = $this->source[$index];

            if ($character === '(') {
                $depth++;

                continue;
            }

            $closesArithmetic = $character === ')' && --$depth === 0;

            if ($closesArithmetic) {
                $this->emitLiteralWord($start, $index + 1);

                return;
            }
        }

        throw ShellLineUnreadable::unfinished('an arithmetic command', $start);
    }

    private function hasOperatorAt(string $text, int $start, int $length): bool
    {
        return substr_compare($this->source, $text, $start, $length) === 0;
    }

    private function closesDescriptor(RedirectType $type): bool
    {
        return $type->isDuplicate() && $this->at($this->position) === '-';
    }

    private function emitRedirect(RedirectType $type, int $descriptor, int $start): void
    {
        $this->append(new Token(
            TokenType::Redirect,
            new SourceRange($start, $this->position),
            redirect: $type,
            descriptor: $descriptor,
        ));
    }

    private function descriptor(int $digits, int $start): int|null
    {
        if ($this->hasNoDescriptorDigits($digits)) {
            return null;
        }

        return (int) substr($this->source, $start, $digits);
    }

    private function startsRedirect(int $start, int $digits, bool $isExtended): bool
    {
        $afterDigits = $this->at($start + $digits);

        return ($afterDigits === '<' || $afterDigits === '>')
            && (! $isExtended || $this->at($start + $digits + 1) !== '(' || $digits !== 0);
    }

    private function readBareOperator(int $start, bool $isExtended): bool
    {
        if ($this->startsArithmeticCommand($start)) {
            $this->readArithmeticCommand($start);

            return true;
        }

        return $this->readNamedOperator($start, $isExtended);
    }

    private function hasCharacterAt(int $index): bool
    {
        return isset($this->source[$index]);
    }

    private function hasDescriptorDigits(int $digits): bool
    {
        return $digits > 0;
    }

    private function hasNonOperatorBang(mixed $type): bool
    {
        return $type === TokenType::Bang && ! $this->isNegation();
    }

    private function hasNoDescriptorDigits(int $digits): bool
    {
        return $digits <= 0;
    }

    private function startsArithmeticCommand(int $start): bool
    {
        return $this->source[$start] === '(' && $this->at($start + 1) === '(' && $this->isAtCommandStart();
    }
}
