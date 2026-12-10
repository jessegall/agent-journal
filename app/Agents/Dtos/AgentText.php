<?php

declare(strict_types=1);

namespace App\Agents\Dtos;

use App\Actors\Contracts\AgentTextRenderer;
use Spatie\LaravelData\Dto;

/**
 * A text the journal puts in an agent's context, by its registered key and the values of its placeholders. Core's
 * keys start with core and live in lang/<language>/agent.php; a domain's start with its own name, in its lang folder.
 * AgentTextRenderer turns it into words where it reaches the agent.
 *
 * @deprecated
 */
final class AgentText extends Dto
{
    /**
     * @param  array<string, string|int|AgentText>  $values
     */
    private function __construct(public readonly string $key, public readonly array $values) {}

    /**
     * The text registered under the key, with these values for its placeholders.
     *
     * @param  array<string, string|int|AgentText>  $values
     */
    public static function of(string $key, array $values = []): self
    {
        return new self($key, $values);
    }

    /**
     * The text given, or the text registered under the key given, which has no values.
     */
    public static function fromString(self|string $text): self
    {
        if (self::isAgentText($text)) {
            return $text;
        }

        return new self($text, []);
    }

    /** @phpstan-assert-if-true self $text */
    private static function isAgentText(self|string $text): bool
    {
        return $text instanceof self;
    }

    /**
     * The text itself, or the text registered under a key with no values; the key is checked where it is written.
     */
    public static function ofKeyOrText(self|string $text): self
    {
        if (self::isTextText($text)) {
            return new self($text, []);
        }

        return $text;
    }

    /** @phpstan-assert-if-true string $text */
    private static function isTextText(self|string $text): bool
    {
        return is_string($text);
    }
}
