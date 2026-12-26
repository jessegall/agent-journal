<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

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
     * @param  Option<string>  $closingWords
     */
    public function __construct(public RunOrigin $origin, public array $texts, public Option $closingWords) {}

    /**
     * All the texts as one.
     */
    public function text(): string
    {
        return implode("\n\n", $this->texts);
    }

    /**
     * Whether the turn wrote nothing but that it has nothing to add.
     */
    public function hasNothingNew(): bool
    {
        return trim($this->text()) === self::NOTHING_NEW;
    }
}
