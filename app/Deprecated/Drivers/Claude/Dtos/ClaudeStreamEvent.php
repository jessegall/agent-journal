<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Claude\Dtos;

use PhpOption\Option;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Optional;
use App\Deprecated\Drivers\Claude\Dtos\ClaudeStreamDelta;

/**
 * One event of the message Claude Code streams, with the piece of a block it carries.
 *
 * @deprecated
 */
final class ClaudeStreamEvent extends Dto
{
    public function __construct(
        public readonly string $type,
        public readonly ClaudeStreamDelta|Optional $delta,
    ) {}

    /**
     * The thinking text the event streams, when it streams displayable thinking.
     *
     * @return Option<string>
     */
    public function thinkingText(): Option
    {
        $delta = $this->delta instanceof ClaudeStreamDelta ? $this->delta : null;

        return Option::fromValue($delta)->flatMap(static fn (ClaudeStreamDelta $found) => $found->thinkingText());
    }
}
