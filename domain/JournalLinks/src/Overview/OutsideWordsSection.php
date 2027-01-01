<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\JournalLinks\States\OutsiderTurnState;
use Override;

/**
 * Says in an agent's overview which messages from outside it got, so it never takes them for its user's words.
 */
final readonly class OutsideWordsSection implements OverviewSection
{
    public function __construct(private KnownFrameReader $frames) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heading(): string
    {
        return __('journal-links.overview.outside_words');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function priority(): int
    {
        return 900;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linesFor(Actor $actor): array
    {
        $lines = [];

        foreach ($this->frames->statesLike($actor, OutsiderTurnState::class) as $state) {
            if ($state instanceof OutsiderTurnState) {
                array_push($lines, ...$state->warning());
            }
        }

        return $lines;
    }
}
