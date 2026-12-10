<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Syntax;

use App\Deprecated\Shell\Enums\UnsupportedKeyword;
use App\Deprecated\Processes\Grammar\Syntax\Token;

/**
 * Follows the tokens of a construct the grammar does not support, such as if or a loop, to find where it ends: at the
 * reserved word that closes it, past nested constructs of the same family, or, for a construct with no closing word,
 * at the first separator outside its parentheses.
 *
 * @deprecated
 */
final class UnsupportedConstruct
{
    /**
     * Words after which the next word stands where a command starts.
     */
    private const array COMMAND_STARTING_WORDS = [
        'do',
        'then',
        'else',
        'elif',
        'time',
        'fi',
        'done',
        'esac',
    ];

    private int $nesting = 0;

    private int $parentheses = 0;

    private bool $isAtCommandStart = false;

    private bool $isClosed = false;

    /**
     * @var list<string> the words that open a construct this terminator also closes, so nesting is counted
     */
    private readonly array $openers;

    public function __construct(private readonly string|null $terminator = null)
    {
        $this->openers = UnsupportedKeyword::closedBy($terminator);
    }

    /**
     * Whether the construct has no closing word and this token, outside its parentheses, ends it before the token.
     */
    public function endsBefore(Token $token): bool
    {
        return $this->terminator === null && $this->parentheses === 0 && $token->type->isCommandSeparator();
    }

    /**
     * Takes in one token of the construct, with its text when it is a plain word.
     */
    public function read(Token $token): void
    {
        $literal = $token->literal();
        $wasAtCommandStart = $this->isAtCommandStart;

        $this->isAtCommandStart = $token->type->isFollowedByCommand() || in_array(
            $literal,
            self::COMMAND_STARTING_WORDS,
            true,
        );

        $groupChange = $this->groupChange($token);

        if ($this->changesGroupDepth($groupChange)) {
            $this->parentheses += $groupChange;

            return;
        }

        $this->validateReservedWord($wasAtCommandStart, $literal);
    }

    public function isClosed(): bool
    {
        return $this->isClosed;
    }

    public function needsClosing(): bool
    {
        return $this->terminator !== null && ! $this->isClosed;
    }

    private function readReservedWord(string $literal): void
    {
        if ($this->isUnsupportedOpener($literal)) {
            $this->nesting++;

            return;
        }

        if ($this->hasDifferentTerminator($literal)) {
            return;
        }

        if ($this->isOutsideGroup()) {
            $this->isClosed = true;

            return;
        }

        $this->nesting--;
    }

    private function groupChange(Token $token): int
    {
        return match (true) {
            $token->type->isGroupOpener() => 1,
            $token->type->isGroupCloser() && $this->parentheses > 0 => -1,
            default => 0,
        };
    }

    private function validateReservedWord(bool $wasAtCommandStart, string|null $literal = null): void
    {
        if ($this->canStartTerminatedCommand($wasAtCommandStart, $literal)) {
            $this->readReservedWord($literal);
        }
    }

    private function isUnsupportedOpener(string $literal): bool
    {
        return in_array($literal, $this->openers, true);
    }

    private function changesGroupDepth(int $change): bool
    {
        return $change !== 0;
    }

    private function hasDifferentTerminator(string $literal): bool
    {
        return $literal !== $this->terminator;
    }

    private function isOutsideGroup(): bool
    {
        return $this->nesting === 0;
    }

    /**
     * @phpstan-assert-if-true !=null $this->terminator
     * @phpstan-assert-if-true !=null $literal
     */
    private function canStartTerminatedCommand(bool $wasAtCommandStart, string|null $literal = null): bool
    {
        return $this->terminator !== null && $wasAtCommandStart && $literal !== null;
    }
}
