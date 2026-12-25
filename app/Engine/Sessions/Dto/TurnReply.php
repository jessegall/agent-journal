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
     * @param  string  $text
     * @param  Option<string>  $closingWords
     */
    public function __construct(public RunOrigin $origin, public string $text, public Option $closingWords) {}

    /**
     * Whether the turn wrote nothing but that it has nothing to add.
     */
    public function hasNothingNew(): bool
    {
        return trim($this->text) === self::NOTHING_NEW;
    }
}
