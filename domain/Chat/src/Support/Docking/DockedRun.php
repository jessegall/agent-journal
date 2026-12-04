<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Processes\Enums\PartEndType;
use App\Processes\Enums\Tone;
use App\Processes\Models\ProcessRun;
use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Data\TerminalOutputData;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Enums\ConsoleStream;
use Domain\Chat\Support\Cards\ConsoleOutput;
use Domain\Chat\Support\Cards\DockCard;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Support\Cards\Duration;
use Domain\Chat\Support\Cards\StateLabel;
use Domain\Chat\Support\Cards\Subtitle;
use Domain\Chat\Support\Cards\Title;

/**
 * A process run as a dock shows it, from the parts it was read with: the operation it runs, never its arguments,
 * whether it still runs, how long it ran, frozen at its end, how it ended, and the last lines it printed.
 */
final readonly class DockedRun implements Dockable
{
    public function __construct(private ProcessRun $run, private TerminalOutputData $printed) {}

    public function identifyFor(DockDefinition $definition): DockIdentity
    {
        return $definition->identity($this->run->id);
    }

    public function composeDockCard(CardContext $context): DockCard
    {
        $parts = $this->run->parts->sortBy(['syntax_node', 'attempt']);

        $last = $parts->last();
        $title = $this->titleOf($last?->operation);
        $ended = $this->run->areLoadedPartsFinal();
        $startedAt = $parts->first()?->started_at;

        $cardParts = [
            new Title('title', $title),
            new StateLabel('state', $ended ? 'Ended' : 'Running', $ended ? Tone::Muted : Tone::Note),
        ];

        if ($startedAt !== null) {
            $cardParts[] = new Duration('duration', $startedAt, $ended ? $last?->ended_at : null);
        }

        if ($ended && $last !== null) {
            $exit = $last->end_type === PartEndType::Exited ? "Exit {$last->end_code}" : 'Did not exit';
            $cardParts[] = new Subtitle('exit', $exit);
        }

        if ($this->printed->lines !== []) {
            $printed = $this->printed;
            $cardParts[] = new ConsoleOutput('output', ConsoleStream::Stdout, $printed->lines, $printed->isTruncated);
        }

        return DockCard::ofParts($title, ...$cardParts);
    }

    /**
     * The name its agent gave the run, else what it runs.
     */
    private function titleOf(string|null $operation): string
    {
        if ($this->run->name !== null) {
            return $this->run->name;
        }

        if ($operation === null) {
            return 'Process run';
        }

        return "Run of {$operation}";
    }
}
