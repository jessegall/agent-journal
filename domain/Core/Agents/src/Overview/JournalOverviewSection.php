<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\Publishing\Contracts\PublishedTextReader;
use Domain\Core\Agents\Enums\OverviewPart;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\JournalTeacherReader;
use Domain\Core\Agents\Support\WalkedAgentReader;
use Override;

/**
 * The line that sends an agent on a user's machine to the text on how to work with the journal, when no domain teaches it
 * another way; an agent in a container has that text in its own instructions file.
 */
final readonly class JournalOverviewSection implements OverviewSection
{
    public function __construct(
        private PublishedTextReader $publishedText,
        private JournalTeacherReader $teachers,
        private WalkedAgentReader $agents,
    ) {}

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

        $worksOnMachine = $this->agents->agentOf($actor->actorId())
            ->filterNot(static fn (Agent $agent): bool => $agent->worksInAgentContainer());

        return $worksOnMachine->flatMap(
            fn (): Option => $this->publishedText->textOf($actor->actorId()),
        )->map(static fn (): array => [self::readingLine()])
            ->getOrElse([]);
    }

    /**
     * Where the agent reads the text whole.
     */
    private static function readingLine(): string
    {
        return __('agents.overview.read_journal', [
            'tool' => ReadOverviewTool::NAME,
            'part' => OverviewPart::Journal->value,
        ]);
    }
}
