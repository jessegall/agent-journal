<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\Publishing\Contracts\PublishedTextReader;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\JournalTeacherReader;
use Override;

/**
 * How to work with the journal in the overview of an agent on a user's machine when no domain teaches it another way;
 * an agent in a container reads it in its own instructions file.
 */
final readonly class JournalOverviewSection implements OverviewSection
{
    public function __construct(private PublishedTextReader $publishedText, private JournalTeacherReader $teachers) {}

    #[Override]
    public function heading(): string
    {
        return __('agents.overview.journal');
    }

    #[Override]
    public function priority(): int
    {
        return 250;
    }

    #[Override]
    public function linesFor(Actor $actor): array
    {
        if ($this->teachers->first()->isDefined()) {
            return [];
        }

        $worksOnMachine = Agent::query()->forActor($actor)->option()
            ->filterNot(static fn (Agent $agent): bool => $agent->worksInAgentContainer());

        return $worksOnMachine->flatMap(
            fn (): Option => $this->publishedText->textOf($actor->actorId()),
        )->map(static fn (string $text): array => [$text])
            ->getOrElse([]);
    }
}
