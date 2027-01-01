<?php

declare(strict_types=1);

namespace App\Engine\Overview\Dto;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalDto;
use App\Engine\Overview\Contracts\CountedOverviewSection;
use App\Engine\Overview\Contracts\OverviewSection;

/**
 * What a section of the overview says to one actor, under its heading.
 */
final class OverviewText extends JournalDto
{
    /**
     * @param  int  $priority
     * @param  string  $heading
     * @param  list<string>  $lines
     */
    public function __construct(
        public readonly int $priority,
        public readonly string $heading,
        public readonly array $lines,
    ) {}

    /**
     * What the section says to the actor.
     */
    public static function of(OverviewSection $section, Actor $actor): self
    {
        if ($section instanceof CountedOverviewSection) {
            return $section->textFor($actor);
        }

        return new self($section->priority(), $section->heading(), $section->linesFor($actor));
    }

    /**
     * Whether the section holds nothing for the actor.
     */
    public function isEmpty(): bool
    {
        return $this->lines === [];
    }

    /**
     * The lines under their heading.
     */
    public function text(): string
    {
        return "## {$this->heading}\n\n".implode("\n", $this->lines);
    }
}
