<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine;

use App\Agents\Models\AgentStackRecord;
use App\Deprecated\Http\Resolvers\Stacks\TickingStacksResolver;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Concerns\ResolvesTargetStacks;
use App\Deprecated\States\Contracts\StateTypeCatalogue;
use App\Deprecated\States\Contracts\Work\FinishingState;
use App\Deprecated\States\Engine\Contracts\Work\TickableState;
use App\Deprecated\States\Engine\Dtos\ScanProgress;
use App\Deprecated\States\Engine\Dtos\TickBatch;
use App\Deprecated\States\Engine\Dtos\TickCandidate;
use App\Deprecated\States\Engine\Exceptions\TickableStateMissing;
use App\Deprecated\States\Exceptions\StateSchemaUnknown;
use App\Deprecated\States\Support\StateLoading\StateBuilder;
use App\Deprecated\Support\References\WorkOccurrence;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use App\Deprecated\States\Engine\SelectedFrame;

/**
 * Selects the ticking frames of a pass: open stacks holding one, in stack and frame order from where the last pass
 * stopped, up to a limit, built from their saved values. Finished frames and switched-off types are skipped; the scan
 * progress lives as long as the engine process.
 *
 * @deprecated
 */
final class TickCandidateSelector
{
    use ResolvesTargetStacks;

    private ScanProgress $progress;

    public function __construct(
        private readonly StateTypeCatalogue $types,
        private readonly StateBuilder $builder,
    ) {
        $this->progress = ScanProgress::start();
    }

    /**
     * The next ticking frames of this pass, up to the limit; once every ticking stack has been examined the next call
     * starts a new pass. Progress counts the positions examined, not the live candidates found.
     */
    public function next(int $limit): TickBatch
    {
        $selected = $this->examineAfter($this->progress, $limit);

        return new TickBatch($this->restore($selected));
    }

    /**
     * Has the next pass begin at this candidate, which this pass had no time left for, anchored on its frame.
     */
    public function startNextPassAt(TickCandidate $candidate): void
    {
        $this->progress = $this->progress->resumeAt($candidate);
    }

    /**
     * The candidate as it stands now, read again in full because an earlier command may have changed any stack: none
     * when its frame is gone or its work is done, otherwise at its real current position.
     *
     * @return Option<TickCandidate>
     */
    public function refresh(TickCandidate $candidate): Option
    {
        $found = $this->authorizedStackOf($candidate->target);
        $active = $found->filter(static fn (AgentStackRecord $record) => $record->isActive());

        if ($active->isEmpty()) {
            return None::create();
        }

        $stackRecord = $active->get();

        return $this->refreshFrame($stackRecord, $candidate);
    }

    /**
     * The ticking frames after the progress, up to the limit, moving the progress past every position examined; when
     * no stack is left the progress starts a new pass.
     *
     * @return list<SelectedFrame>
     */
    private function examineAfter(ScanProgress $progress, int $limit): array
    {
        $ticking = $this->types->ticking();

        $stackRecords = TickingStacksResolver::from($progress->stackId, $limit)->resolve();

        $selected = [];
        $last = $progress;

        foreach ($stackRecords as $stackRecord) {
            foreach ($stackRecord->frames->all() as $position => $record) {
                if ($this->fillsTick($selected, $limit)) {
                    $this->progress = $last;

                    return $selected;
                }

                if (! $progress->isAhead($stackRecord->id, $stackRecord->version, $position, $record->id)) {
                    continue;
                }

                $isTicking = $ticking->contains($record->typeKey);
                $delivered = $isTicking ? [$record->id] : [];
                $last = $last->after($stackRecord->id, $stackRecord->version, $position, $record->id, $delivered);

                if ($isTicking) {
                    $selected[] = new SelectedFrame($stackRecord, $record, $position);
                }
            }
        }

        $this->progress = $stackRecords->count() < $limit ? ScanProgress::start() : $last;

        return $selected;
    }

    /**
     * Builds the state of each selected frame from its saved values, keeping stack and frame order; a frame whose
     * type is switched off or whose work is finished is no candidate.
     *
     * @param  list<SelectedFrame>  $selected
     * @return list<TickCandidate>
     */
    private function restore(array $selected): array
    {
        $candidates = [];

        foreach ($selected as $frame) {
            $type = $this->types->registry()->get($frame->typeKey());

            if (! $type->isEnabled()) {
                continue;
            }

            $hasDifferentSchema = $frame->record->schemaVersion !== $type->schemaVersion;

            if ($hasDifferentSchema) {
                throw StateSchemaUnknown::for($frame->record->description(), $type->schemaVersion);
            }

            $state = $this->builder->restore($type, $frame->record->values);

            if (! $this->hasFinishedWork($state)) {
                $candidates[] = $this->candidate($frame, $state);
            }
        }

        return $candidates;
    }

    private function candidate(SelectedFrame $frame, AgentState $state): TickCandidate
    {
        if (! $this->isTickableState($state)) {
            throw TickableStateMissing::forType($frame->typeKey(), $state::class);
        }

        $occurrence = WorkOccurrence::of($frame->record->typeKey, $frame->record->subject);

        return new TickCandidate(
            $frame->stackRecord->target,
            $frame->stackRecord->id,
            $frame->stackRecord->version,
            $frame->record->id,
            $frame->position,
            $frame->record->enteredAt,
            $state,
            $occurrence,
        );
    }

    /** @return Option<TickCandidate> */
    private function refreshFrame(AgentStackRecord $stackRecord, TickCandidate $candidate): Option
    {
        foreach ($stackRecord->frames->all() as $position => $record) {
            $isCandidateFrame = $record->id === $candidate->frameId;

            if ($isCandidateFrame) {
                $restored = $this->restore([new SelectedFrame($stackRecord, $record, $position)]);

                $hasRestoredFrame = $restored !== [];

                if (! $hasRestoredFrame) {
                    return None::create();
                }

                return new Some($restored[0]);
            }
        }

        return None::create();
    }

    /** @phpstan-assert-if-true TickableState $state */
    private function isTickableState(AgentState $state): bool
    {
        return $state instanceof TickableState;
    }

    private function hasFinishedWork(AgentState $state): bool
    {
        return $state instanceof FinishingState && $state->isFinished();
    }

    /** @param  array<array-key, mixed>  $selected */
    private function fillsTick(array $selected, int $limit): bool
    {
        return count($selected) === $limit;
    }
}
