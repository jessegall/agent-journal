<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Http\Responses\ScrolledList;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use Domain\Chat\Data\ScrollReadFailureData;
use Domain\Chat\Data\StreamPositionData;
use Domain\Chat\Data\TerminalLinesPageData;
use Domain\Chat\Data\TerminalScrollScopeData;
use Domain\Chat\Data\TerminalStatusData;
use Domain\Chat\Enums\ScrollReadStatus;
use Domain\Chat\Http\Pages\Chat\Resolvers\TerminalOutputDataResolver;
use Domain\Chat\Http\Requests\ChatScrollRequest;
use Domain\Chat\Support\VisibleRunSource;
use Illuminate\Contracts\Encryption\Encrypter;
use Inertia\ScrollProp;

/**
 * @deprecated
 */
final readonly class TerminalScrollSource
{
    public function __construct(
        private CurrentActor $actors,
        private ChatScrollRequest $request,
        private Encrypter $encryption,
        private ScrollTokenReader $tokens,
        private VisibleRunSource $runs,
    ) {}

    /**
     * @return list<TerminalScrollScopeData>
     */
    public function scopes(ChatScrollSubject|null $subject = null): array
    {
        $slots = array_filter($this->request->slots(), fn (array $slot) => isset($slot['runId']));
        $visible = $this->visibleRunIdsOf($slots);
        $scopes = [];

        foreach ($slots as $slot) {
            if ($this->isVisibleSlot($slot, $visible)) {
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
        if (! $this->hasSlots($slots)) {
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

        if ($this->hasMatchingPreviousPosition($token, $previous, $current)) {
            return $previous->descriptor($token);
        }

        return $current->descriptor($this->encryption->encrypt($current));
    }

    /**
     * The scroll props a terminal occurrence token names, its output and its status; none for any other token.
     *
     * @return list<string>
     */
    public function propertiesOf(string $token): array
    {
        $occurrence = $this->occurrence($token);

        if ($occurrence === null) {
            return [];
        }

        $scope = $occurrence->descriptor($token);

        return [$scope->output, $scope->status];
    }

    /**
     * @return ScrollProp<TerminalLinesPageData>|TerminalStatusData|ScrollReadFailureData
     */
    public function read(
        string $property,
        ChatScrollSubject|null $subject = null,
    ): ScrollProp|TerminalStatusData|ScrollReadFailureData {
        $token = $this->request->occurrence();
        $occurrence = $this->occurrence($token);

        if ($this->hasNoCurrentOccurrence($occurrence, $subject)) {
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
        if ($this->hasUnknownTerminalProperty($property, $scope)) {
            return $this->failure(ScrollReadStatus::Refused);
        }

        $run = $this->runs->among($occurrence->runId)[0] ?? null;

        if ($run === null) {
            return $this->failure(ScrollReadStatus::Refused);
        }

        $segment = $occurrence->segmentOf($run);

        if ($this->hasMissingSegment($occurrence, $segment)) {
            return $this->failure(ScrollReadStatus::Refused);
        }

        if ($this->namesSectionStatus($property, $scope)) {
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

        if ($this->hasUnreadablePosition($cursor, $position)) {
            return $this->failure(ScrollReadStatus::Expired);
        }

        $requestId = $this->request->requestId();
        $anchor = $this->terminalAnchor();

        $resolver = TerminalOutputDataResolver::forOccurrence(
            $occurrence,
            $scope,
            $segment,
            $position,
            $cursor,
            $requestId,
            $anchor,
        );

        return ScrolledList::selected($resolver, 'fragmentKey');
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
        if (! $this->hasPiece($slot)) {
            return null;
        }

        return (int) $slot['piece'];
    }

    /**
     * @param  array<string, mixed>  $slot
     */
    private function streamOf(array $slot): OutputStream|null
    {
        if (! $this->hasStream($slot)) {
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

        if ($this->isTerminalOccurrence($occurrence)) {
            return $occurrence;
        }

        return null;
    }

    private function position(
        string|null $token,
        TerminalOccurrence $occurrence,
        SegmentRun|null $segment = null,
    ): TerminalPosition|null {
        if ($this->hasNoSegmentToken($token, $segment)) {
            return null;
        }

        $position = $this->decrypt($token);

        if ($this->hasMatchingTerminalPosition($position, $occurrence, $segment)) {
            return $position;
        }

        return null;
    }

    private function decrypt(string $token): mixed
    {
        if (! $this->hasToken($token)) {
            return null;
        }

        return $this->tokens->read($token);
    }

    private function failure(ScrollReadStatus $status): ScrollReadFailureData
    {
        return ScrollReadFailureData::from(['status' => $status, 'requestId' => $this->request->requestId()]);
    }

    /**
     * @phpstan-assert-if-true TerminalOccurrence $occurrence
     */
    private function isTerminalOccurrence(mixed $occurrence): bool
    {
        return $occurrence instanceof TerminalOccurrence;
    }

    /**
     * @param  array<array-key, mixed>  $slots
     *
     * @phpstan-assert-if-true !array{} $slots
     */
    private function hasSlots(array $slots): bool
    {
        return $slots !== [];
    }

    /**
     * @phpstan-assert-if-true !'' $token
     */
    private function hasToken(string $token): bool
    {
        return $token !== '';
    }

    /**
     * @param  array<array-key, mixed>  $slot
     */
    private function hasPiece(array $slot): bool
    {
        return isset($slot['piece']);
    }

    /**
     * @param  array<array-key, mixed>  $slot
     */
    private function hasStream(array $slot): bool
    {
        return isset($slot['stream']);
    }

    private function namesSectionStatus(string $property, TerminalScrollScopeData $scope): bool
    {
        return $property === $scope->status;
    }

    /**
     * @param  array<array-key, mixed>  $slot
     * @param  array<array-key, mixed>  $visible
     */
    private function isVisibleSlot(array $slot, array $visible): bool
    {
        return in_array($slot['runId'], $visible, true);
    }

    /**
     * @phpstan-assert-if-true !=null $token
     * @phpstan-assert-if-true !=null $previous
     */
    private function hasMatchingPreviousPosition(
        mixed $token,
        TerminalOccurrence|null $previous,
        TerminalOccurrence $current,
    ): bool {
        return $token !== null && $previous !== null && $previous->matches($current);
    }

    /**
     * @phpstan-assert-if-false !=null $occurrence
     */
    private function hasNoCurrentOccurrence(
        TerminalOccurrence|null $occurrence = null,
        ChatScrollSubject|null $subject = null,
    ): bool {
        return $occurrence === null || ! $this->isCurrent($occurrence, $subject);
    }

    private function hasUnknownTerminalProperty(
        string $property,
        TerminalScrollScopeData $scope,
    ): bool {
        return $property !== $scope->output && $property !== $scope->status;
    }

    /**
     * @phpstan-assert-if-true =null $segment
     */
    private function hasMissingSegment(
        TerminalOccurrence $occurrence,
        SegmentRun|null $segment = null,
    ): bool {
        return $occurrence->segmentId !== null && $segment === null;
    }

    /**
     * @phpstan-assert-if-true !=null $cursor
     * @phpstan-assert-if-true =null $position
     */
    private function hasUnreadablePosition(
        string|null $cursor = null,
        TerminalPosition|null $position = null,
    ): bool {
        return $cursor !== null && $position === null;
    }

    /**
     * @phpstan-assert-if-false !=null $token
     * @phpstan-assert-if-false !=null $segment
     */
    private function hasNoSegmentToken(
        string|null $token = null,
        SegmentRun|null $segment = null,
    ): bool {
        return $token === null || $segment === null;
    }

    /**
     * @phpstan-assert-if-true =\Domain\Chat\Http\Support\TerminalPosition $position
     */
    private function hasMatchingTerminalPosition(
        mixed $position,
        TerminalOccurrence $occurrence,
        SegmentRun|null $segment = null,
    ): bool {
        return $position instanceof TerminalPosition
            && $position->occurrence === $occurrence->key
            && $position->segment === $segment->id;
    }
}
