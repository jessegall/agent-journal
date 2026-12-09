<?php

declare(strict_types=1);

namespace App\Drivers\Codex\Dtos;

use PhpOption\Option;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Optional;

/**
 * The body of a Codex response or notification: the thread or the turn it carries, or the piece of text it streams.
 */
final class CodexBody extends Dto
{
    public function __construct(
        public readonly CodexThread|Optional $thread,
        public readonly CodexTurn|Optional $turn,
        public readonly string|Optional $delta = new Optional(),
    ) {}

    /**
     * The thread the body carries.
     *
     * @return Option<CodexThread>
     */
    public function carriedThread(): Option
    {
        return Option::fromValue($this->thread)->filter(self::isThread(...));
    }

    /**
     * The turn the body carries.
     *
     * @return Option<CodexTurn>
     */
    public function carriedTurn(): Option
    {
        return Option::fromValue($this->turn)->filter(self::isTurn(...));
    }

    private static function isThread(CodexThread|Optional $thread): bool
    {
        return $thread instanceof CodexThread;
    }

    private static function isTurn(CodexTurn|Optional $turn): bool
    {
        return $turn instanceof CodexTurn;
    }
}
