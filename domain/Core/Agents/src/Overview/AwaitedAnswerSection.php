<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\Overview\ShortList;
use Domain\Core\Agents\Contracts\AwaitedAnswerSource;
use Domain\Core\Agents\Dto\AwaitedAnswer;
use Domain\Core\Agents\Dto\AwaitedAnswers;
use Override;

/**
 * What an agent asked and got no answer to, however long ago, in its overview.
 */
final readonly class AwaitedAnswerSection implements OverviewSection
{
    /**
     * How many of them it names at most.
     */
    private const int LINE_LIMIT = 5;

    public function __construct(private Journal $journal) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heading(): string
    {
        return __('agents.overview.awaited_answers');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function priority(): int
    {
        return 110;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linesFor(Actor $actor): array
    {
        $found = $this->journal->extensions()
            ->implementing(AwaitedAnswerSource::class)
            ->gather(static fn (AwaitedAnswerSource $source): array => [$source->awaitedBy($actor, self::LINE_LIMIT)]);

        $answers = array_merge([], ...array_column($found, 'answers'));

        usort($answers, self::byTime(...));

        $lines = array_column(array_slice($answers, 0, self::LINE_LIMIT), 'line');
        $leftOut = array_sum(array_map(self::countOf(...), $found)) - count($lines);

        return [...$lines, ...ShortList::othersLine($leftOut, 'agents.overview.awaited_answers_left_out')];
    }

    /**
     * Orders two of them, the one asked longest ago first.
     */
    private static function byTime(AwaitedAnswer $first, AwaitedAnswer $second): int
    {
        return $first->askedAt <=> $second->askedAt;
    }

    /**
     * How many there are of the sort.
     */
    private static function countOf(AwaitedAnswers $found): int
    {
        return $found->count;
    }
}
