<?php

declare(strict_types=1);

namespace App\Drivers\Routines;

use App\Bus\Routines\ActionDirection;
use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\EntryStatus;
use App\Bus\Routines\Models\RoutineEntry;
use App\Bus\Routines\ReadRoutineOwnership;
use App\Bus\Routines\ReadRoutineRun;
use App\Bus\Routines\ReadUnresolvedRoutineAttempt;
use App\Bus\Routines\RoutineRecord;
use App\Bus\Routines\RoutineRecordId;
use App\Bus\Routines\RoutineStatus;
use App\Docker\ContainerOwnership;
use App\Docker\Dtos\ContainerInspection;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\ContainerSummary;
use Illuminate\Support\Str;

final readonly class RoutineContainerOwnership
{
    private const string PREFIX = 'routine/';

    public function __construct(private ContainerOwnership $ownership) {}

    public function mark(ContainerStart $start, ActionIdentity $identity): ContainerStart
    {
        $operation = self::PREFIX.$identity->key();

        return $this->ownership->markForOperation($start, $operation);
    }

    public function claims(ContainerSummary $candidate): bool
    {
        $operation = $candidate->labels[ContainerOwnership::OPERATION] ?? '';

        return str_starts_with($operation, self::PREFIX);
    }

    public function runIdOf(ContainerSummary $candidate): string|null
    {
        $operation = $candidate->labels[ContainerOwnership::OPERATION] ?? '';
        $entry = $this->entry($operation);

        return $entry?->workflow_id;
    }

    public function permitsRemoval(ContainerInspection $found, string $runId): bool
    {
        $operation = $found->config->labels[ContainerOwnership::OPERATION] ?? '';
        $entry = $this->entry($operation);

        if ($entry === null || $entry->workflow_id !== $runId || $this->hasUnresolvedAttempt($entry)) {
            return false;
        }

        $reader = RoutineRecord::readerForId(ReadRoutineRun::class, $runId);
        $run = $reader->read()->getOrElse(null);

        if ($run === null || $run->status->isRunnable() || $run->status === RoutineStatus::Blocked) {
            return false;
        }

        return $entry->status === EntryStatus::Completed && $entry->inverse_status === null;
    }

    private function entry(string $operation): RoutineEntry|null
    {
        $parts = explode('/', $operation);

        if (count($parts) !== 3 || $parts[0] !== 'routine' || ! Str::isUlid($parts[1])
            || ActionDirection::tryFrom($parts[2]) !== ActionDirection::Forward) {
            return null;
        }

        $reader = RoutineRecord::readerForId(ReadRoutineOwnership::class, $parts[1]);

        return $reader->read()->getOrElse(null);
    }

    private function hasUnresolvedAttempt(RoutineEntry $entry): bool
    {
        $scope = new RoutineRecordId($entry->id);
        $reader = RoutineRecord::reader(ReadUnresolvedRoutineAttempt::class, 'entry', $scope);

        return $reader->exists();
    }
}
