<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Dtos;

use App\Deprecated\Access\Exceptions\AdmissionStartedNoRun;
use Spatie\LaravelData\Dto;
use App\Deprecated\Access\Dtos\AdmittedRun;
use App\Deprecated\Access\Dtos\AccessAdmissionResultRefusal;

/**
 * One shell admission's decision for a whole line: the admitted run with the id of its queued run, or the refusal
 * that started nothing.
 *
 * @deprecated
 */
final class AccessAdmissionResult extends Dto
{
    private function __construct(
        public readonly AdmittedRun|AccessAdmissionResultRefusal $decision,
        private readonly string|null $queuedRunId = null,
    ) {}

    public static function allowed(AdmittedRun $run, string $runId): self
    {
        return new self($run, $runId);
    }

    public static function refused(AccessAdmissionResultRefusal $refusal): self
    {
        return new self($refusal);
    }

    public function isAllowed(): bool
    {
        return $this->decision instanceof AdmittedRun;
    }

    /**
     * The id of the run the admission queued.
     *
     * @throws AdmissionStartedNoRun
     */
    public function runId(): string
    {
        return $this->queuedRunId ?? throw AdmissionStartedNoRun::refused();
    }
}
