<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Codex\Dtos;

use PhpOption\Option;
use Spatie\LaravelData\Dto;
use App\Deprecated\Drivers\Codex\Dtos\CodexThread;
use App\Deprecated\Drivers\Codex\Dtos\CodexTurn;

/**
 * The body of a Codex response or notification: the thread or the turn it carries, or the piece of text it streams.
 *
 * @deprecated
 */
final class CodexBody extends Dto
{
    public function __construct(
        public readonly CodexThread|null $thread = null,
        public readonly CodexTurn|null $turn = null,
        public readonly string|null $delta = null,
    ) {}

    /**
     * The thread the body carries.
     *
     * @return Option<CodexThread>
     */
    public function carriedThread(): Option
    {
        return Option::fromValue($this->thread);
    }

    /**
     * The turn the body carries.
     *
     * @return Option<CodexTurn>
     */
    public function carriedTurn(): Option
    {
        return Option::fromValue($this->turn);
    }
}
