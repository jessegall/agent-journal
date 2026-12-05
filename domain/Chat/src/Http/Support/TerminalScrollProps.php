<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Actors\Contracts\CurrentActor;
use App\Http\Data\ScrollReadFailureData;
use App\Http\Data\TerminalScrollScopeData;
use App\Http\Enums\ScrollReadStatus;
use App\Http\Pages\ScrollPageProp;
use App\Processes\Contracts\StoredOutput;
use App\Processes\Enums\OutputStream;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use Domain\Chat\Data\StreamPositionData;
use Domain\Chat\Data\TerminalLinesPageData;
use Domain\Chat\Data\TerminalStatusData;
use Domain\Chat\Http\Pages\Chat\Resolvers\TerminalOutputResolver;
use Domain\Chat\Http\Requests\ChatScrollRequest;
use Domain\Chat\Support\VisibleRuns;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\Encrypter;
use Inertia\ScrollProp;

final readonly class TerminalScrollProps
{
    public function __construct(
        private CurrentActor $actors,
        private ChatScrollRequest $request,
        private Encrypter $encryption,
        private VisibleRuns $runs,
        private StoredOutput $output,
    ) {}

    /** @return list<TerminalScrollScopeData> */
    public function scopes(ChatScrollSubject|null $subject): array
    {
        $slots = array_filter($this->request->slots(), fn (array $slot) => isset($slot['runId']));

        if ($slots === []) {
            return [];
        }

        $ids = array_values(array_unique(array_column($slots, 'runId')));
        $visible = array_map(fn (ProcessRun $run) => $run->id, $this->runs->among($ids));
        $scopes = [];

        foreach ($slots as $slot) {
            if (! in_array($slot['runId'], $visible, true)) {
                continue;
            }

            $current = new TerminalOccurrence(
                $this->actors->actor()->text(),
                $this->request->host(),
                $slot['slot'],
                $slot['runId'],
                isset($slot['piece']) ? (int) $slot['piece'] : null,
                isset($slot['stream']) ? OutputStream::from($slot['stream']) : null,
                bin2hex(random_bytes(16)),
                $subject?->identity(),
                $slot['segmentId'] ?? null,
            );
            $token = $slot['token'] ?? '';
            $previous = $this->occurrence($token);

            if ($previous !== null && $previous->matches($current)) {
                $scopes[] = $previous->descriptor($token);

                continue;
            }

            $scopes[] = $current->descriptor($this->encryption->encrypt($current));
        }

        return $scopes;
    }

    /** @return ScrollProp<TerminalLinesPageData>|TerminalStatusData|ScrollReadFailureData */
    public function read(
        string $property,
        ChatScrollSubject|null $subject,
    ): ScrollProp|TerminalStatusData|ScrollReadFailureData {
        $token = $this->request->occurrence();
        $occurrence = $this->occurrence($token);

        if ($occurrence === null || ! $this->isCurrent($occurrence, $subject)) {
            return $this->failure(ScrollReadStatus::Denied);
        }

        $scope = $occurrence->descriptor($token);

        if ($property !== $scope->output && $property !== $scope->status) {
            return $this->failure(ScrollReadStatus::Denied);
        }

        $run = $this->runs->among([$occurrence->runId])[0] ?? null;

        if ($run === null) {
            return $this->failure(ScrollReadStatus::Denied);
        }

        $segment = $occurrence->segmentOf($run);

        if ($occurrence->segmentId !== null && $segment === null) {
            return $this->failure(ScrollReadStatus::Denied);
        }

        if ($property === $scope->status) {
            return $this->status($occurrence, $segment);
        }

        $cursor = $this->request->cursor($scope->position);
        $position = $this->position($cursor, $occurrence, $segment);

        if ($cursor !== null && $position === null) {
            return $this->failure(ScrollReadStatus::Expired);
        }

        return ScrollPageProp::make(new TerminalOutputResolver(
            $this->output,
            $this->encryption,
            $occurrence,
            $scope,
            $segment,
            $position,
            $cursor,
            $this->request->requestId(),
            $this->request->terminalAnchor(),
        ), 'fragmentId');
    }

    private function status(TerminalOccurrence $occurrence, SegmentRun|null $segment): TerminalStatusData
    {
        $ends = array_map(
            fn (OutputStream $stream) => new StreamPositionData($stream, $segment?->committedLengthOf($stream) ?? 0),
            $occurrence->streams(),
        );
        $finished = $segment !== null && $segment->lifecycle->isFinal();

        return TerminalStatusData::from([
            'status' => ScrollReadStatus::Ready,
            'segmentId' => $segment?->id,
            'finished' => $finished,
            'incomplete' => $finished && (! $segment->streams_drained || ! $segment->capture_state->isComplete()),
            'drained' => $segment?->streams_drained ?? false,
            'ends' => $ends,
        ]);
    }

    private function isCurrent(TerminalOccurrence $occurrence, ChatScrollSubject|null $subject): bool
    {
        return $occurrence->viewer === $this->actors->actor()->text()
            && $occurrence->host === $this->request->host()
            && $occurrence->chat === $subject?->identity();
    }

    private function occurrence(string $token): TerminalOccurrence|null
    {
        $occurrence = $this->decrypt($token);

        return $occurrence instanceof TerminalOccurrence ? $occurrence : null;
    }

    private function position(
        string|null $token,
        TerminalOccurrence $occurrence,
        SegmentRun|null $segment,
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

        try {
            return $this->encryption->decrypt($token);
        } catch (DecryptException) {
            return null;
        }
    }

    private function failure(ScrollReadStatus $status): ScrollReadFailureData
    {
        return ScrollReadFailureData::from(['status' => $status, 'requestId' => $this->request->requestId()]);
    }
}
