<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use Domain\Chat\Data\TerminalScrollScopeData;

/**
 * @deprecated
 */
final readonly class TerminalOccurrence
{
    public function __construct(
        public string $viewer,
        public string $host,
        public string $slot,
        public string $runId,
        public int|null $piece,
        public OutputStream|null $stream,
        public string $key,
        public string|null $chat = null,
        public string|null $segmentId = null,
    ) {}

    public function matches(self $current): bool
    {
        return $this->viewer === $current->viewer
            && $this->host === $current->host
            && $this->slot === $current->slot
            && $this->runId === $current->runId
            && $this->piece === $current->piece
            && $this->stream === $current->stream
            && $this->chat === $current->chat
            && $this->segmentId === $current->segmentId;
    }

    public function segmentOf(ProcessRun $run): SegmentRun|null
    {
        if ($this->segmentId !== null) {
            return $run->segments->firstWhere('id', $this->segmentId);
        }

        if ($this->piece === null) {
            return $run->segments->sortBy(['syntax_node', 'attempt'])->last();
        }

        return $run->segments->where('syntax_node', $this->piece)->sortByDesc('attempt')->first();
    }

    /**
     * @return non-empty-list<OutputStream>
     */
    public function streams(): array
    {
        if ($this->stream === null) {
            return [
                OutputStream::Stdout,
                OutputStream::Merged,
                OutputStream::Stderr,
            ];
        }

        return [$this->stream];
    }

    public function descriptor(string $token): TerminalScrollScopeData
    {
        return TerminalScrollScopeData::from([
            'slot' => $this->slot,
            'runId' => $this->runId,
            'token' => $token,
            'output' => 'terminalOutput_'.$this->key,
            'position' => 'terminalPosition_'.$this->key,
            'status' => 'terminalStatus_'.$this->key,
        ]);
    }
}
