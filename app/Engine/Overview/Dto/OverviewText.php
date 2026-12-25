<?php

declare(strict_types=1);

namespace App\Engine\Overview\Dto;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalDto;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\Overview\Enums\ShorteningTurn;

/**
 * What a section of the overview says to one actor, under its heading.
 */
final class OverviewText extends JournalDto
{
    /**
     * @param  string  $heading
     * @param  list<string|OverviewList>  $parts
     */
    public function __construct(public readonly string $heading, public readonly array $parts) {}

    /**
     * What the section says to the actor.
     */
    public static function of(OverviewSection $section, Actor $actor): self
    {
        return new self($section->heading(), $section->linesFor($actor));
    }

    /**
     * Whether the section holds nothing for the actor.
     */
    public function isEmpty(): bool
    {
        return $this->parts === [];
    }

    /**
     * The text with the lists of that turn that much shorter together, or as short as they may become.
     */
    public function shortenedBy(ShorteningTurn $turn, int $bytes): self
    {
        $parts = [];
        $excess = $bytes;

        foreach ($this->parts as $part) {
            if ($part instanceof OverviewList && $part->turn->is($turn)) {
                $shorter = $part->shortenedBy($excess);
                $excess -= $part->bytes() - $shorter->bytes();

                $parts[] = $shorter;
            } else {
                $parts[] = $part;
            }
        }

        return new self($this->heading, $parts);
    }

    /**
     * The lines under their heading.
     */
    public function text(): string
    {
        return implode("\n", ["## {$this->heading}", '', ...array_map(self::textOf(...), $this->parts)]);
    }

    /**
     * The line as it is, or the text of the list.
     */
    private static function textOf(string|OverviewList $part): string
    {
        if ($part instanceof OverviewList) {
            return $part->text();
        }

        return $part;
    }
}
