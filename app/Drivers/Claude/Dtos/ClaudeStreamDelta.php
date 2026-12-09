<?php

declare(strict_types=1);

namespace App\Drivers\Claude\Dtos;

use PhpOption\Option;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Optional;

/**
 * The piece of a content block Claude Code streams, with the thinking text of a thinking block.
 */
final class ClaudeStreamDelta extends Dto
{
    public function __construct(
        public readonly string|Optional $type,
        public readonly string|Optional $thinking,
    ) {}

    /**
     * The thinking text the piece carries, when it is displayable thinking.
     *
     * @return Option<string>
     */
    public function thinkingText(): Option
    {
        $text = $this->type === 'thinking_delta' ? $this->thinking : null;

        return Option::fromValue($text)->filter(self::isDisplayable(...));
    }

    private static function isDisplayable(string|Optional $text): bool
    {
        return is_string($text) && $text !== '';
    }
}
