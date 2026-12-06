<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines;

use App\Bus\Routines\EntryStatus;
use App\Bus\Routines\Exceptions\RoutineActionWaiting;
use App\Bus\Routines\HistoryPosition;
use App\Bus\Routines\Models\RoutineRun;
use App\Bus\Routines\ReadRoutineEntry;
use App\Bus\Routines\ReadRoutineRun;
use App\Bus\Routines\RoutineAdmission;
use App\Bus\Routines\RoutinePayload;
use App\Bus\Routines\RoutineQueue;
use App\Bus\Routines\RoutineRecord;
use App\Bus\Routines\RoutineStatus;
use App\Bus\Routines\RoutineUpdateDelivery;
use App\Bus\Routines\RoutineWriter;
use App\Projects\Data\GitObservationReceiptData;
use App\Projects\Data\ProjectCloneReceiptData;
use App\Projects\Exceptions\ProjectFolderReceiptMissing;
use App\Projects\Models\ProjectFolder;
use App\Projects\Project\Routines\Actions\InspectProjectProgress;
use App\Projects\Project\Routines\Data\ProjectCommandInput;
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

    public function cloneInto(string $exportId, string $operationId, string $generation): string
    {
        $command = ProjectCommandInput::from([
            'exportId' => $exportId,
            'operationId' => $operationId,
            'relativePath' => '',
            'credentialGeneration' => $generation,
        ]);

        return $this->submit($operationId, $command)->id;
    }

    public function observeGit(ProjectFolder $folder, string $sessionProjectId): GitObservationReceiptData
    {
        $run = $this->gitRun($folder, $sessionProjectId);
        $receipt = $this->result($run);

        if (! $receipt instanceof GitObservationReceiptData) {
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
        $command = ProjectCommandInput::from([
            'exportId' => $folder->export_id,
            'operationId' => (string) Str::ulid(),
            'relativePath' => '',
            'credentialGeneration' => null,
        ]);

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

        if (! $receipt instanceof ProjectCloneReceiptData) {
            throw ProjectFolderReceiptMissing::forOperation($operationId);
        }

        return $receipt;
    }

    public function poll(string $runId): bool
    {
        $reader = RoutineRecord::readerForId(ReadRoutineRun::class, $runId);
        $run = $reader->read()->getOrElse(null);

        if ($run === null || ! $run->status->isRunnable()) {
            return false;
        }

        $this->observe($run);

        return true;
    }

    private function observe(RoutineRun $run): void
    {
        $running = $this->started($run);

        if ($running === null || $running->deadline()->lessThanOrEqualTo(CarbonImmutable::now())) {
            return;
        }

        $observed = $this->inspection->inspect($running);

        if ($running->hasChanged($observed)) {
            $type = ProjectCloneRoutine::noticeType();
            $key = hash('sha256', $observed->toJson());
            $this->writer->write(fn () => $this->updates->accept($run, $key, $type, $observed));
        }
    }

    private function started(RoutineRun $run): RunningProjectCommand|null
    {
        $position = new HistoryPosition($run->id, HistoryPosition::MAIN, self::START_POSITION);
        $entry = RoutineRecord::reader(ReadRoutineEntry::class, $position)->read()->getOrElse(null);

        if ($entry === null || $entry->status !== EntryStatus::Completed || $entry->result === null) {
            return null;
        }

        $result = $this->payload->replay([RunningProjectCommand::class], $run->version, $entry->result);

        return $result instanceof RunningProjectCommand ? $result : null;
    }

    private function result(RoutineRun $run): ProjectCloneReceiptData|GitObservationReceiptData
    {
        if ($run->status->isRunnable()) {
            throw RoutineActionWaiting::forRun($run->id);
        }

        if ($run->status !== RoutineStatus::Completed || $run->result === null) {
            throw ProjectFolderReceiptMissing::forOperation($run->subject_key);
        }

        $result = $this->payload->replay(ProjectCloneRegistration::RECEIPTS, $run->version, $run->result);

        if ($result instanceof ProjectCloneReceiptData || $result instanceof GitObservationReceiptData) {
            return $result;
        }

        throw ProjectFolderReceiptMissing::forOperation($run->subject_key);
    }
}
