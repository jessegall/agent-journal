<?php

declare(strict_types=1);

namespace App\Engine\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\Overview\Dto\OverviewText;
use App\Engine\States\CurrentWalk;

/**
 * Puts together what an agent has to know when it starts or lost its context: the sections of every domain, whole.
 */
final readonly class OverviewReader
{
    /**
     * What stands between two texts of an overview.
     */
    public const string SEPARATOR = "\n\n";

    public function __construct(private Journal $journal, private CurrentWalk $walk) {}

    /**
     * The sections that hold something for the actor in their order, each under its heading. What several of them read,
     * such as the project the actor works in, is read once.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    public function textsFor(Actor $actor): array
    {
        $sections = $this->journal->extensions()->implementing(OverviewSection::class);
        $texts = $this->walk->alone(static fn (): array => $sections->gather(self::textsOf(?, $actor)));

        usort($texts, self::byPriority(...));

        return array_map(self::textOf(...), $texts);
    }

    /**
     * Whether a section holds something for the actor. It asks from the bottom up and stops at the first that does, as the
     * lowest sections are for nearly every agent.
     */
    public function hasTextFor(Actor $actor): bool
    {
        $sections = $this->journal->extensions()->implementing(OverviewSection::class)->make();

        usort($sections, self::byLowestPriority(...));

        return array_any($sections, static fn (OverviewSection $section): bool => $section->linesFor($actor) !== []);
    }

    /**
     * Orders two sections by their priority, the lowest first.
     */
    private static function byLowestPriority(OverviewSection $first, OverviewSection $second): int
    {
        return $first->priority() <=> $second->priority();
    }

    /**
     * The text of the section; none when it holds nothing for the actor.
     *
     * @param  OverviewSection  $section
     * @param  Actor  $actor
     * @return list<OverviewText>
     */
    private static function textsOf(OverviewSection $section, Actor $actor): array
    {
        $text = OverviewText::of($section, $actor);

        if ($text->isEmpty()) {
            return [];
        }

        return [$text];
    }

    /**
     * Orders two sections by their priority, the highest first.
     */
    private static function byPriority(OverviewText $first, OverviewText $second): int
    {
        return $second->priority <=> $first->priority;
    }

    /**
     * The section as it is read.
     */
    private static function textOf(OverviewText $text): string
    {
        return $text->text();
    }
}
