<?php

declare(strict_types=1);

namespace App\Problems\Sources;

use App\Problems\Data\ProblemObservation;
use App\Problems\Data\ProblemSubject;
use App\Problems\Dtos\InstallationFailure;
use App\Problems\Dtos\InstallationService;
use App\Problems\Dtos\ProblemCheck;
use App\Problems\Enums\InstallationFaultCode;
use App\Problems\Enums\ProblemReason;
use App\Problems\Enums\ProblemSeverity;
use App\Problems\Enums\ProblemType;
use App\Problems\Models\Problem;
use App\Problems\Problem\ProblemScanContext;

/**
 * Turns the updater's snapshot into problems: a service the supervisor gave up on is an error with its log command
 * and no restart; a healthy service, or one a complete configuration no longer names, is gone; an unavailable
 * snapshot, or a service still being tried, keeps what was recorded.
 */
final readonly class InstallationProblems
{
    /**
     * @return iterable<ProblemSubject>
     */
    public function candidates(ProblemScanContext $scan): iterable
    {
        $subjects = array_map(
            fn (InstallationService $service) => new ProblemSubject(ProblemType::InstallationService, $service->name),
            $scan->installation->givenUp(),
        );

        $keys = array_map(fn (ProblemSubject $subject) => $subject->key(), $subjects);

        $active = $this->active($keys);

        foreach ($subjects as $subject) {
            if (! in_array($subject->key(), $active, true)) {
                yield $subject;
            }
        }
    }

    public function lockSubject(ProblemSubject $subject, ProblemScanContext $scan): ProblemCheck
    {
        return $this->check($subject, $scan);
    }

    private function check(ProblemSubject $subject, ProblemScanContext $scan): ProblemCheck
    {
        $snapshot = $scan->installation;

        if (! $snapshot->isAvailable) {
            return ProblemCheck::unavailable();
        }

        $service = $snapshot->service($subject->id);

        if ($service === null) {
            return ProblemCheck::absent('It is no longer part of the installation.');
        }

        $failure = $service->failure;

        if ($failure === null) {
            return ProblemCheck::absent('The updater found it running again.');
        }

        // A service the supervisor still tries keeps what was recorded: it opens nothing and closes nothing.
        if (! $failure->isExhausted) {
            return ProblemCheck::unavailable();
        }

        return ProblemCheck::present($this->observation($subject, $service->name, $failure));
    }

    private function observation(
        ProblemSubject $subject,
        string $name,
        InstallationFailure $failure,
    ): ProblemObservation {
        [$reasonCode, $reason] = match ($failure->code) {
            InstallationFaultCode::Missing => [
                ProblemReason::Missing,
                'It was never started.',
            ],
            InstallationFaultCode::Stopped => [
                ProblemReason::Stopped,
                $this->stopped($failure),
            ],
            InstallationFaultCode::Unhealthy => [
                ProblemReason::Unhealthy,
                'It runs but reports unhealthy.',
            ],
            InstallationFaultCode::FailedStep => [
                ProblemReason::FailedStep,
                "The step ended with exit status {$failure->exitStatus}.",
            ],
        };

        return new ProblemObservation(
            $subject,
            ProblemSeverity::Error,
            "Installation · {$name}",
            $failure->since(),
            "The updater could not bring back {$name} after {$failure->attempts} tries",
            $reasonCode,
            $reason,
            "Read its log on the journal's machine for the cause. Once it stays up, the updater's next check "
                .'clears this.',
            "docker compose logs {$name} --tail 50",
            null,
        );
    }

    private function stopped(InstallationFailure $failure): string
    {
        if ($failure->exitStatus === null) {
            return 'It stopped.';
        }

        return "It stopped with exit status {$failure->exitStatus}.";
    }

    /**
     * @param  list<string>  $keys
     * @return array<mixed>
     */
    private function active(array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        return Problem::query()->active()->ofActiveKeys($keys)->pluck('active_key')->all();
    }
}
