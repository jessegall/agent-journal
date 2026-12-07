<?php

declare(strict_types=1);

namespace App\Drivers\Routines;

use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\Enums\ActionDirection;
use App\Bus\Routines\Enums\EntryStatus;
use App\Bus\Routines\Enums\RoutineStatus;
use App\Bus\Routines\Models\RoutineEntry;
use App\Bus\Routines\ReadRoutineOwnership;
use App\Bus\Routines\ReadRoutineRun;
use App\Bus\Routines\ReadUnresolvedRoutineAttempt;
use App\Bus\Routines\RoutineRecord;
use App\Bus\Routines\RoutineRecordId;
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

    public function recognizes(ContainerInspection $found): bool
    {
        $operation = $found->config->labels[ContainerOwnership::OPERATION] ?? null;

        return self::hasRoutineLabel($operation) && $this->ownership->hasScope($found->config->labels);
    }

    public function ownsRecordedStart(ContainerInspection $found): bool
    {
        $hasCreator = $this->recognizes($found) || $this->ownership->hasCreatorOperation($found);

        return $hasCreator && $this->ownership->hasScope($found->config->labels) && $found->isAsStarted();
    }

    public function isVerified(): bool
    {
        return $this->ownership->isVerified();
    }

    public function matches(ContainerInspection $found, ActionIdentity $identity): bool
    {
        $operation = self::PREFIX.$identity->key();

        return $this->recognizes($found) && $found->hasLabel(ContainerOwnership::OPERATION, $operation);
    }

    public function claims(ContainerSummary $candidate): bool
    {
        $operation = $candidate->labels[ContainerOwnership::OPERATION] ?? null;

        return self::hasRoutineLabel($operation);
    }

    public function runIdOf(ContainerSummary $candidate): string|null
    {
        $operation = $candidate->labels[ContainerOwnership::OPERATION] ?? null;
        $entry = $this->entry($operation);

        return $entry?->workflow_id;
    }

    public function permitsRemoval(ContainerInspection $found, string $runId): bool
    {
        $operation = $found->config->labels[ContainerOwnership::OPERATION] ?? null;
        $entry = $this->entry($operation);

        if ($this->hasNoResolvedEntryForRun($entry, $runId)) {
            return false;
        }

        return $this->hasEnded($runId) && $entry->status === EntryStatus::Completed && $entry->inverse_status === null;
    }

    private function hasEnded(string $runId): bool
    {
        $reader = RoutineRecord::readerForId(ReadRoutineRun::class, $runId);
        $run = $reader->read()->getOrElse(null);

        return $run !== null && ! $run->status->isRunnable() && $run->status !== RoutineStatus::Blocked;
    }

    private static function hasRoutineLabel(string|null $operation = null): bool
    {
        return $operation !== null && str_starts_with($operation, self::PREFIX);
    }

    private function entry(string|null $operation = null): RoutineEntry|null
    {
        if ($operation === null) {
            return null;
        }

        $operationSegments = explode('/', $operation);

        if ($this->hasInvalidOperationPath($operationSegments)) {
            return null;
        }

        $reader = RoutineRecord::readerForId(ReadRoutineOwnership::class, $operationSegments[1]);

        return $reader->read()->getOrElse(null);
    }

    private function hasUnresolvedAttempt(RoutineEntry $entry): bool
    {
        $scope = new RoutineRecordId($entry->id);
        $reader = RoutineRecord::reader(ReadUnresolvedRoutineAttempt::class, $scope);

        return $reader->exists();
    }

    /** @phpstan-assert-if-false !=null $entry */
    private function hasNoResolvedEntryForRun(\App\Bus\Routines\Models\RoutineEntry|null $entry, string $runId): bool
    {
        return $entry === null || $entry->workflow_id !== $runId || $this->hasUnresolvedAttempt($entry);
    }

    /** @param  array<array-key, mixed>  $operationSegments */
    private function hasInvalidOperationPath(array $operationSegments): bool
    {
        return count($operationSegments) !== 3 || $operationSegments[0] !== 'routine' || ! Str::isUlid($operationSegments[1])
            || ActionDirection::tryFrom($operationSegments[2]) !== ActionDirection::Forward;
    }
}
