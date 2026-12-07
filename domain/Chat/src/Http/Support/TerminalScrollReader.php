<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Actors\Contracts\CurrentActor;
use App\Http\Responses\ScrolledList;
use App\Processes\Enums\OutputStream;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use Domain\Chat\Data\ScrollReadFailureData;
use Domain\Chat\Data\StreamPositionData;
use Domain\Chat\Data\TerminalLinesPageData;
use Domain\Chat\Data\TerminalScrollScopeData;
use Domain\Chat\Data\TerminalStatusData;
use Domain\Chat\Enums\ScrollReadStatus;
use Domain\Chat\Http\Pages\Chat\Resolvers\TerminalOutputResolver;
use Domain\Chat\Http\Requests\ChatScrollRequest;
use Domain\Chat\Support\VisibleRunQuery;
use Illuminate\Contracts\Encryption\Encrypter;
use Inertia\ScrollProp;

final readonly class TerminalScrollReader
{
    public function __construct(
        private CurrentActor $actors,
        private ChatScrollRequest $request,
        private Encrypter $encryption,
        private ScrollTokenReader $tokens,
        private VisibleRunQuery $runs,
    ) {}

    /** @return list<TerminalScrollScopeData> */
    public function scopes(ChatScrollSubject|null $subject = null): array
    {
        $slots = array_filter($this->request->slots(), fn (array $slot) => isset($slot['runId']));
        $visible = $this->visibleRunIdsOf($slots);
        $scopes = [];

        foreach ($slots as $slot) {
            if (in_array($slot['runId'], $visible, true)) {
                $scopes[] = $this->scopeOf($slot, $subject);
            }
        }

        return $scopes;
    }

    /**
     * The runs of the slots the reader may see; none read when no slot names a run.
     *
     * @param  array<array<string, mixed>>  $slots
     * @return list<string>
     */
    private function visibleRunIdsOf(array $slots): array
    {
        if ($slots === []) {
            return [];
        }

        $runIds = array_column($slots, 'runId');
        $uniqueRunIds = array_unique($runIds);
        $ids = array_values($uniqueRunIds);

        return array_map(fn (ProcessRun $run) => $run->id, $this->runs->among($ids));
    }

    /**
     * The slot's scope: the one its token already holds while it still matches, else a newly sealed one.
     *
     * @param  array<string, mixed>  $slot
     */
    private function scopeOf(array $slot, ChatScrollSubject|null $subject = null): TerminalScrollScopeData
    {
        $current = $this->occurrenceOf($slot, $subject);
        $token = $slot['token'] ?? null;
        $previous = $this->previousOccurrence($token);

        if ($token !== null && $previous !== null && $previous->matches($current)) {
            return $previous->descriptor($token);
        }

        return $current->descriptor($this->encryption->encrypt($current));
    }

    /** @return ScrollProp<TerminalLinesPageData>|TerminalStatusData|ScrollReadFailureData */
    public function read(
        string $property,
        ChatScrollSubject|null $subject = null,
    ): ScrollProp|TerminalStatusData|ScrollReadFailureData {
        $token = $this->request->occurrence();
        $occurrence = $this->occurrence($token);

        if ($occurrence === null || ! $this->isCurrent($occurrence, $subject)) {
            return $this->failure(ScrollReadStatus::Refused);
        }

        $scope = $occurrence->descriptor($token);

        return $this->readScope($property, $occurrence, $scope);
    }

    /**
     * @return ScrollProp<TerminalLinesPageData>|TerminalStatusData|ScrollReadFailureData
     */
    private function readScope(
        string $property,
        TerminalOccurrence $occurrence,
        TerminalScrollScopeData $scope,
    ): ScrollProp|TerminalStatusData|ScrollReadFailureData {
        if ($property !== $scope->output && $property !== $scope->status) {
            return $this->failure(ScrollReadStatus::Refused);
        }

        $run = $this->runs->among([$occurrence->runId])[0] ?? null;

        if ($run === null) {
            return $this->failure(ScrollReadStatus::Refused);
        }

        $segment = $occurrence->segmentOf($run);

        if ($occurrence->segmentId !== null && $segment === null) {
            return $this->failure(ScrollReadStatus::Refused);
        }

        if ($property === $scope->status) {
            return $this->status($occurrence, $segment);
        }

        return $this->output($occurrence, $scope, $segment);
    }

    /**
     * @return ScrollProp<TerminalLinesPageData>|ScrollReadFailureData
     */
    private function output(
        TerminalOccurrence $occurrence,
        TerminalScrollScopeData $scope,
        SegmentRun|null $segment = null,
    ): ScrollProp|ScrollReadFailureData {
        $cursor = $this->request->cursor($scope->position);
        $position = $this->position($cursor, $occurrence, $segment);

        if ($cursor !== null && $position === null) {
            return $this->failure(ScrollReadStatus::Expired);
        }

        $requestId = $this->request->requestId();
        $anchor = $this->terminalAnchor();

        $resolver = TerminalOutputResolver::forOccurrence(
            $occurrence,
            $scope,
            $segment,
            $position,
            $cursor,
            $requestId,
            $anchor,
        );

        return new ScrolledList($resolver, 'fragmentKey');
    }

    private function terminalAnchor(): StreamPositionData|null
    {
        $stream = $this->request->terminalStream();

        if ($stream === null) {
            return null;
        }

        return new StreamPositionData($stream, $this->request->terminalByte());
    }

    /**
     * @param  array<string, mixed>  $slot
     */
    private function occurrenceOf(array $slot, ChatScrollSubject|null $subject = null): TerminalOccurrence
    {
        $piece = $this->pieceOf($slot);
        $stream = $this->streamOf($slot);
        $key = bin2hex(random_bytes(16));

        return new TerminalOccurrence(
            $this->actors->actor()->text(),
            $this->request->host(),
            $slot['slot'],
            $slot['runId'],
            $piece,
            $stream,
            $key,
            $subject?->identity(),
            $slot['segmentId'] ?? null,
        );
    }

    /**
     * @param  array<string, mixed>  $slot
     */
    private function pieceOf(array $slot): int|null
    {
        if (! isset($slot['piece'])) {
            return null;
        }

        return (int) $slot['piece'];
    }

    /**
     * @param  array<string, mixed>  $slot
     */
    private function streamOf(array $slot): OutputStream|null
    {
        if (! isset($slot['stream'])) {
            return null;
        }

        return OutputStream::from($slot['stream']);
    }

    private function previousOccurrence(string|null $token = null): TerminalOccurrence|null
    {
        if ($token === null) {
            return null;
        }

        return $this->occurrence($token);
    }

    private function committedLength(SegmentRun|null $segment, OutputStream $stream): int
    {
        if ($segment === null) {
            return 0;
        }

        return $segment->committedLengthOf($stream);
    }

    private function status(TerminalOccurrence $occurrence, SegmentRun|null $segment = null): TerminalStatusData
    {
        $ends = array_map(
            fn (OutputStream $stream) => new StreamPositionData($stream, $this->committedLength($segment, $stream)),
            $occurrence->streams(),
        );

        $finished = $segment !== null && $segment->lifecycle->isFinal();

        return TerminalStatusData::from([
            'status' => ScrollReadStatus::Ready,
            'segmentId' => $segment?->id,
            'isFinished' => $finished,
            'isIncomplete' => $finished && (! $segment->streams_drained || ! $segment->capture_state->isComplete()),
            'isDrained' => $segment !== null && $segment->streams_drained,
            'ends' => $ends,
        ]);
    }

    private function isCurrent(TerminalOccurrence $occurrence, ChatScrollSubject|null $subject = null): bool
    {
        return $occurrence->viewer === $this->actors->actor()->text()
            && $occurrence->host === $this->request->host()
            && $occurrence->chat === $subject?->identity();
    }

    private function occurrence(string $token): TerminalOccurrence|null
    {
        $occurrence = $this->decrypt($token);

        if ($occurrence instanceof TerminalOccurrence) {
            return $occurrence;
        }

        return null;
    }

    private function position(
        string|null $token,
        TerminalOccurrence $occurrence,
        SegmentRun|null $segment = null,
    ): TerminalPosition|null {
        if ($token === null || $segment === null) {
            return null;
        }

        $position = $this->decrypt($token);

        if ($position instanceof TerminalPosition
            && $position->occurrence === $occurrence->key
            && $position->segment === $segment->id) {
            return $position;
        }

        return null;
    }

    private function decrypt(string $token): mixed
    {
        if ($token === '') {
            return null;
        }

        return $this->tokens->read($token);
    }

    private function failure(ScrollReadStatus $status): ScrollReadFailureData
    {
        return ScrollReadFailureData::from(['status' => $status, 'requestId' => $this->request->requestId()]);
    }
}
