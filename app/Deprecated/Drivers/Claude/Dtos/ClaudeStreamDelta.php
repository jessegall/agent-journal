<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Claude\Dtos;

use PhpOption\Option;
use Spatie\LaravelData\Dto;

/**
 * The piece of a content block Claude Code streams, with the thinking text of a thinking block.
 *
 * @deprecated
 */
final class ClaudeStreamDelta extends Dto
{
    public function __construct(
        public readonly string|null $type = null,
        public readonly string|null $thinking = null,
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

    private static function isDisplayable(string $text): bool
    {
        return $text !== '';
    }
}
