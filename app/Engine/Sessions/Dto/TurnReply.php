<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The reply an agent's turn ended with, the run the turn worked in, and of that reply the words it closed with; none
 * when it closed with words that only end an answer it sent before.
 */
final readonly class TurnReply
{
    /**
     * What an agent closes with when it has nothing to add to what it wrote before; nobody sees it.
     */
    public const string NOTHING_NEW = 'Done.';

    /**
     * @param  RunOrigin  $origin
     * @param  non-empty-list<string>  $texts  all it wrote that stands in no message yet, its closing words last
     * @param  Option<string>  $closingWords  what it closed with; none when that only follows an answer it had just sent
     */
    public function __construct(
        public RunOrigin $origin,
        public array $texts,
        public Option $closingWords = new None(),
    ) {}

    /**
     * All the texts as one.
     */
    public function text(): string
    {
        return implode("\n\n", $this->texts);
    }

    /**
     * Whether the turn closed with an answer of its own, after work it did since it last answered.
     */
    public function hasClosingWords(): bool
    {
        return $this->closingWords->isDefined();
    }

    /**
     * The reply without a last word that only says there is nothing to add to what the turn wrote before it, so the text
     * before it closes the reply. For who reads the closing words alone nothing is left.
     */
    public function withoutNothingNew(): self
    {
        $before = array_slice($this->texts, 0, -1);

        if ($before === [] || ! self::saysNothingNew(array_last($this->texts))) {
            return $this;
        }

        return new self($this->origin, $before, new None());
    }

    /**
     * Whether the turn wrote nothing but that it has nothing to add.
     */
    public function hasNothingNew(): bool
    {
        return self::saysNothingNew($this->text());
    }

    /**
     * Whether the words only say that the agent has nothing to add, with or without the full stop.
     */
    public static function saysNothingNew(string $words): bool
    {
        return in_array(trim($words), [self::NOTHING_NEW, rtrim(self::NOTHING_NEW, '.')], true);
    }
}
