<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Drivers\Enums\DriverTextType;
use Carbon\CarbonImmutable;

/**
 * The next words of a text an agent is writing: which text of the turn they belong to, their place in it, and when that
 * text began, which is where it stands in its chat.
 */
final readonly class TurnTextPiece
{
    /**
     * @param  DriverTextType  $type
     * @param  int  $number  the number of the text within its turn, from one
     * @param  int  $position  the place of these words among the pieces of the text, from one
     * @param  string  $words
     * @param  CarbonImmutable  $startedAt  when the text began, the same for each of its pieces
     */
    public function __construct(
        public DriverTextType $type,
        public int $number,
        public int $position,
        public string $words,
        public CarbonImmutable $startedAt,
    ) {}

    /**
     * The id of the text within its turn.
     */
    public function textId(): string
    {
        return self::idOfText($this->number);
    }

    /**
     * The id of the text with the number.
     */
    public static function idOfText(int $number): string
    {
        return "text-{$number}";
    }

    /**
     * Whether the words open their text.
     */
    public function isFirst(): bool
    {
        return $this->position === 1;
    }
}
