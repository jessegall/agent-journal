<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines;

use App\Bus\Routines\Exceptions\RoutineActionWaiting;
use App\Bus\Routines\Models\RoutineRun;
use App\Bus\Routines\ReadRoutineRun;
use App\Bus\Routines\RoutineAdmission;
use App\Bus\Routines\RoutinePayload;
use App\Bus\Routines\RoutineQueue;
use App\Bus\Routines\RoutineRecord;
use App\Bus\Routines\RoutineUpdateDelivery;
use App\Bus\Routines\RoutineWriter;
use App\Projects\Data\GitObservationReceiptData;
use App\Projects\Data\ProjectCloneReceiptData;
use App\Projects\Dtos\Support\ProjectCloneRequest;
use App\Projects\Exceptions\ProjectFolderReceiptMissing;
use App\Projects\Models\ProjectFolder;
use App\Projects\Project\Routines\Actions\InspectProjectProgress;
use App\Projects\Project\Routines\Data\ProjectCommandInput;
use App\Projects\Project\Routines\Data\ProjectProgress;
use App\Projects\Project\Routines\Data\RunningProjectCommand;
use App\Projects\Project\Routines\Jobs\WatchProjectCommand;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Str;

final readonly class ProjectCommandService
{
    private const int START_POSITION = 4;

    public function __construct(
        private RoutineAdmission $admission,
        private RoutineWriter $writer,
        private RoutinePayload $payload,
        private RoutineUpdateDelivery $updates,
        private RoutineQueue $queue,
        private InspectProjectProgress $inspection,
        private Dispatcher $jobs,
    ) {}

    public function isEnabled(): bool
    {
        return $this->queue->isEnabled();
    }

    public function cloneInto(ProjectCloneRequest $request): string
    {
        $command = ProjectCommandInput::forClone($request);

        return $this->submit($request->operationId, $command)->id;
    }

    public function observeGit(ProjectFolder $folder, string $sessionProjectId): GitObservationReceiptData
    {
        $run = $this->gitRun($folder, $sessionProjectId);
        $receipt = $this->result($run);

        if (! $this->isGitObservationReceiptData($receipt)) {
            throw ProjectFolderReceiptMissing::forOperation($run->subject_key);
        }

        return $receipt;
    }

    private function gitRun(ProjectFolder $folder, string $sessionProjectId): RoutineRun
    {
        $type = ProjectCloneRoutine::type();
        $subject = "{$sessionProjectId}:{$folder->id}:{$folder->generation}";

        return $this->writer->write(fn () => $this->admission->find($type, $subject)
            ?? $this->beginGit($folder, $subject));
    }

    private function beginGit(ProjectFolder $folder, string $subject): RoutineRun
    {
        $command = ProjectCommandInput::forGit($folder);

        return $this->submit($subject, $command);
    }

    private function submit(string $subject, ProjectCommandInput $command): RoutineRun
    {
        $type = ProjectCloneRoutine::type();
        $run = $this->admission->submit($type, $subject, $command);
        $this->jobs->dispatch(new WatchProjectCommand($run->id));

        return $run;
    }

    public function cloneResult(string $operationId, string $runId): ProjectCloneReceiptData
    {
        $run = ReadRoutineRun::forSubject($runId, ProjectCloneRoutine::type(), $operationId);

        if ($run === null) {
            throw ProjectFolderReceiptMissing::forOperation($operationId);
        }

        $receipt = $this->result($run);

        if (! $this->isProjectCloneReceiptData($receipt)) {
            throw ProjectFolderReceiptMissing::forOperation($operationId);
        }

        return $receipt;
    }

    public function poll(string $runId): bool
    {
        $reader = RoutineRecord::readerForId(ReadRoutineRun::class, $runId);
        $run = $reader->read()->getOrElse(null);

        if ($this->hasNoRunnableCommand($run)) {
            return false;
        }

        $this->observe($run);

        return true;
    }

    private function observe(RoutineRun $run): void
    {
        $running = $this->started($run);

        if ($this->hasNoActiveCommand($running)) {
            return;
        }

        $observed = $this->inspection->inspect($running);

        if ($running->hasChanged($observed)) {
            $this->writer->write(fn () => $this->recordObservation($run->id, $observed));
        }
    }

    private function recordObservation(string $runId, ProjectProgress $observed): void
    {
        $reader = RoutineRecord::readerForId(ReadRoutineRun::class, $runId);
        $run = $reader->read()->getOrElse(null);

        if ($this->hasNoRunnableCommand($run)) {
            return;
        }

        if ($run->recordChangedObservation($observed)) {
            $type = ProjectCloneRoutine::noticeType();
            $key = (string) Str::ulid();
            $this->updates->accept($run, $key, $type, $observed);
        }
    }

    private function started(RoutineRun $run): RunningProjectCommand|null
    {
        $result = $this->payload->recordedAt($run, self::START_POSITION, [RunningProjectCommand::class]);

        if ($this->isRunningProjectCommand($result)) {
            return $result;
        }

        return null;
    }

    private function result(RoutineRun $run): ProjectCloneReceiptData|GitObservationReceiptData
    {
        if ($run->status->isRunnable()) {
            throw RoutineActionWaiting::forRun($run->id);
        }

        $result = $this->payload->completed($run, ProjectCloneRegistration::RECEIPTS);

        if ($this->hasCommandReceipt($result)) {
            return $result;
        }

        throw ProjectFolderReceiptMissing::forOperation($run->subject_key);
    }

    /** @phpstan-assert-if-true GitObservationReceiptData $receipt */
    private function isGitObservationReceiptData(
        ProjectCloneReceiptData|GitObservationReceiptData $receipt,
    ): bool {
        return $receipt instanceof GitObservationReceiptData;
    }

    /** @phpstan-assert-if-true ProjectCloneReceiptData $receipt */
    private function isProjectCloneReceiptData(
        ProjectCloneReceiptData|GitObservationReceiptData $receipt,
    ): bool {
        return $receipt instanceof ProjectCloneReceiptData;
    }

    /** @phpstan-assert-if-true RunningProjectCommand $result */
    private function isRunningProjectCommand(mixed $result): bool
    {
        return $result instanceof RunningProjectCommand;
    }

    /** @phpstan-assert-if-false !=null $run */
    private function hasNoRunnableCommand(\App\Bus\Routines\Models\RoutineRun|null $run = null): bool
    {
        return $run === null || ! $run->status->isRunnable();
    }

    /** @phpstan-assert-if-false !=null $running */
    private function hasNoActiveCommand(
        \App\Projects\Project\Routines\Data\RunningProjectCommand|null $running = null,
    ): bool
    {
        return $running === null || $running->deadline()->lessThanOrEqualTo(CarbonImmutable::now());
    }

    /** @phpstan-assert-if-false !=\App\Projects\Data\ProjectCloneReceiptData $result */
    private function hasCommandReceipt(mixed $result): bool
    {
        return $result instanceof ProjectCloneReceiptData || $result instanceof GitObservationReceiptData;
    }
}
