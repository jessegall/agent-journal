<?php

declare(strict_types=1);

namespace App\Engine\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Overview\Contracts\OverviewSection;

/**
 * Puts together what an agent has to know when it starts or lost its context: the sections of every domain.
 */
final readonly class OverviewReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The sections that hold something for the actor, each under its heading.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    public function textsFor(Actor $actor): array
    {
        return $this->journal->extensions()
            ->implementing(OverviewSection::class)
            ->gather(static fn (OverviewSection $section): array => self::textsOf($section, $actor));
    }

    /**
     * The section as one text; none when it holds nothing for the actor.
     *
     * @param  OverviewSection  $section
     * @param  Actor  $actor
     * @return list<string>
     */
    private static function textsOf(OverviewSection $section, Actor $actor): array
    {
        $lines = $section->linesFor($actor);

        if ($lines === []) {
            return [];
        }

        return [implode("\n", ["## {$section->heading()}", '', ...$lines])];
    }
}
