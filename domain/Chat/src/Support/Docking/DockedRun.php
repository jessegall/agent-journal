<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Http\Navigation\Enums\Icon;
use App\Processes\Enums\PartEndType;
use App\Processes\Enums\Tone;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessRun;
use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Data\TerminalOutputData;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Enums\CardWidth;
use Domain\Chat\Enums\StateMark;
use Domain\Chat\Support\Cards\ConsoleOutput;
use Domain\Chat\Support\Cards\DockCard;
use Domain\Chat\Support\Cards\DockHeader;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Support\Cards\Duration;
use Domain\Chat\Support\Cards\StateLabel;
use Domain\Chat\Support\Cards\Subtitle;

/**
 * A process run as a dock shows it, from the parts it was read with: the operation it runs, never its arguments,
 * whether it still runs, how long it ran, frozen at its end, how it ended, and the last lines it printed.
 */
final readonly class DockedRun implements Dockable
{
    private const string TITLE = 'Process';

    public function __construct(private ProcessRun $run, private TerminalOutputData $printed) {}

    public function identifyFor(DockDefinition $definition): DockIdentity
    {
        return $definition->identity($this->run->id);
    }

    public function composeDockCard(CardContext $context): DockCard
    {
        $parts = $this->run->parts->sortBy(['syntax_node', 'attempt']);

        $last = $parts->last();
        $description = $this->titleOf($last?->operation);
        $hasEnded = $this->run->areLoadedPartsFinal();
        $startedAt = $parts->first()?->started_at;

        $state = $this->stateOf($hasEnded, $startedAt === null, $last);
        $details = [];

        if ($startedAt !== null) {
            $details[] = new Duration('duration', $startedAt, $hasEnded ? $last?->ended_at : null);
        }

        if ($hasEnded && $last !== null) {
            $exit = $last->end_type === PartEndType::Exited ? "Exit {$last->end_code}" : 'Did not exit';
            $details[] = new Subtitle('exit', $exit);
        }

        $header = new DockHeader(self::TITLE, Icon::Terminal, $state, $details, CardWidth::Fitted, $description);
        $cardParts = [];

        if ($this->printed->lines() !== [] || ! $hasEnded) {
            $cardParts[] = new ConsoleOutput('output', $this->printed);
        }

        return DockCard::ofParts($header, ...$cardParts);
    }

    /**
     * Where the run stands: starting until its first part spawns, busy while it runs, done once its last part exited
     * cleanly, failed when it exited with an error or did not exit.
     */
    private function stateOf(bool $hasEnded, bool $isStarting, PartRun|null $last): StateLabel
    {
        if (! $hasEnded && $isStarting) {
            return new StateLabel('state', 'Starting', Tone::Note, StateMark::Busy);
        }

        if (! $hasEnded) {
            return new StateLabel('state', 'Running', Tone::Note, StateMark::Busy);
        }

        if ($last?->end_type === PartEndType::Exited && $last->end_code === 0) {
            return new StateLabel('state', 'Finished', Tone::Good, StateMark::Done);
        }

        return new StateLabel('state', 'Failed', Tone::Danger, StateMark::Failed);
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
