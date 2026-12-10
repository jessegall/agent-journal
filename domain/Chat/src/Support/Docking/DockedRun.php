<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Processes\Enums\SegmentEndType;
use App\Deprecated\Processes\Enums\Tone;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use Carbon\CarbonImmutable;
use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Data\TerminalSelectorData;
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
 * A process run as a dock shows it, from the segments it was read with: the operation it runs, never its arguments,
 * whether it still runs, how long it ran, frozen at its end, how it ended, and the last lines it printed.
 *
 * @deprecated
 */
final readonly class DockedRun implements Dockable
{
    private const string TITLE = 'Process';

    public function __construct(private ProcessRun $run) {}

    public function identifyFor(DockDefinition $definition): DockIdentity
    {
        return $definition->identity($this->run->id);
    }

    public function composeDockCard(CardContext $context): DockCard
    {
        $header = $this->header();
        $selector = new TerminalSelectorData($this->run->id);

        return DockCard::ofElements($header, new ConsoleOutput('output', $selector));
    }

    private function header(): DockHeader
    {
        $segments = $this->run->segments->sortBy(['syntax_node', 'attempt']);
        $last = $segments->last();
        $description = $this->titleOf($last?->operation);
        $hasEnded = $this->run->areLoadedSegmentsFinal();
        $startedAt = $segments->first()?->started_at;
        $state = $this->stateOf($hasEnded, $startedAt === null, $last);

        return $this->runHeader($description, $state, $startedAt, $hasEnded, $last);
    }

    /**
     * Where the run stands: starting until its first segment spawns, busy while it runs, done once its last segment exited
     * cleanly, failed when it exited with an error or did not exit.
     */
    private function stateOf(bool $hasEnded, bool $isStarting, SegmentRun|null $last = null): StateLabel
    {
        if ($this->isStillStarting($hasEnded, $isStarting)) {
            return new StateLabel('state', 'Starting', Tone::Note, StateMark::Busy);
        }

        if (! $hasEnded) {
            return new StateLabel('state', 'Running', Tone::Note, StateMark::Busy);
        }

        if ($this->hasSuccessfulExit($last)) {
            return new StateLabel('state', 'Finished', Tone::Good, StateMark::Done);
        }

        return new StateLabel('state', 'Failed', Tone::Danger, StateMark::Failed);
    }

    /**
     * The name its agent gave the run, else what it runs.
     */
    private function titleOf(string|null $operation = null): string
    {
        if ($this->run->name !== null) {
            return $this->run->name;
        }

        if ($operation === null) {
            return 'Process run';
        }

        return "Run of {$operation}";
    }

    private function runHeader(
        string $description,
        StateLabel $state,
        CarbonImmutable|null $startedAt,
        bool $hasEnded,
        SegmentRun|null $last = null,
    ): DockHeader {
        $details = [];

        if ($startedAt !== null) {
            $details[] = new Duration('duration', $startedAt, $hasEnded ? $last?->ended_at : null);
        }

        if ($this->hasFinalSegment($hasEnded, $last)) {
            $exit = $last->end_type === SegmentEndType::Exited ? "Exit {$last->end_code}" : 'Did not exit';
            $details[] = new Subtitle('exit', $exit);
        }

        return new DockHeader(self::TITLE, Icon::Terminal, $state, $details, CardWidth::Fitted, $description);
    }

    private function isStillStarting(bool $hasEnded, bool $isStarting): bool
    {
        return ! $hasEnded && $isStarting;
    }

    private function hasSuccessfulExit(SegmentRun|null $last = null): bool
    {
        return $last?->end_type === SegmentEndType::Exited && $last->end_code === 0;
    }

    /**

     * @phpstan-assert-if-true !=null $last

     */
    private function hasFinalSegment(bool $hasEnded, SegmentRun|null $last = null): bool
    {
        return $hasEnded && $last !== null;
    }
}
