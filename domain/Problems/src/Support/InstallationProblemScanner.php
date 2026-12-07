<?php

declare(strict_types=1);

namespace Domain\Problems\Support;

use App\Installation\Dtos\InstallationFailure;
use App\Installation\Dtos\InstallationProblemSnapshot;
use App\Installation\Dtos\InstallationService;
use App\Installation\Enums\InstallationFaultCode;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Problems\Data\ProblemObservation;
use Domain\Problems\Data\ProblemSubject;
use Domain\Problems\Dtos\ProblemCheck;
use Domain\Problems\Enums\ProblemReason;
use Domain\Problems\Enums\ProblemSeverity;
use Domain\Problems\Enums\ProblemType;
use Domain\Problems\Models\Problem;
use Domain\Problems\Resolvers\ProblemResolver;

/**
 * Turns the updater's snapshot into problems: a service the supervisor gave up on is an error with its log command
 * and no restart; a healthy service, or one a complete configuration no longer names, is gone; an unavailable
 * snapshot, or a service still being tried, keeps what was recorded.
 */
final readonly class InstallationProblemScanner
{
    public const string RUNNING_AGAIN = 'The updater found it running again.';

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProblemResolver $problem,

    ) {}

    /**
     * Where a problem with an installation service comes from, as the console shows it.
     */
    public static function sourceOf(string $service): string
    {
        return "Installation · {$service}";
    }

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
            if (! self::isAlreadyActive($subject, $active)) {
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

        // A subject the scan does not read, such as a browser error, stays as recorded; the owner may ignore it.
        if (! self::canReadSubject($subject, $snapshot)) {
            return ProblemCheck::unavailable();
        }

        $service = $snapshot->service($subject->id);

        if ($service === null) {
            return ProblemCheck::absent('It is no longer part of the installation.');
        }

        $failure = $service->failure;

        if ($failure === null) {
            return ProblemCheck::absent(self::RUNNING_AGAIN);
        }

        // A service the supervisor still tries keeps what was recorded: it opens nothing and closes nothing.
        if (! self::hasGivenUp($failure)) {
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

        $source = self::sourceOf($name);
        $since = $failure->since();

        return new ProblemObservation(
            $subject,
            ProblemSeverity::Error,
            $source,
            $since,
            "The updater could not bring back {$name} after {$failure->attempts} tries",
            $reasonCode,
            $reason,
            "Read its log on the journal's machine for the cause. Once it stays up, the updater's next check "
                .'clears this.',
            "docker compose logs {$name} --tail 50",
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
        if (! $this->hasSubjectKeys($keys)) {
            return [];
        }

        return $this->problem->activeKeysAmong($keys)->resolve();
    }

    /** @param  array<array-key, mixed>  $keys */
    private function hasSubjectKeys(array $keys): bool
    {
        return ! ($keys === []);
    }

    /** @param array<mixed> $active */
    private static function isAlreadyActive(ProblemSubject $subject, array $active): bool
    {
        return in_array($subject->key(), $active, true);
    }

    private static function canReadSubject(ProblemSubject $subject, InstallationProblemSnapshot $snapshot): bool
    {
        return $subject->type->isScanned() && $snapshot->isAvailable;
    }

    private static function hasGivenUp(InstallationFailure $failure): bool
    {
        return $failure->isExhausted;
    }
}
