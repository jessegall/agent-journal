<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Toolkits\Data\ProgramProbeData;
use Domain\Toolkits\Enums\AttemptOperation;

/**
 * What a worker reports about its attempt: the operation, the build version it was queued at, the attempt's number and
 * secret, the catalogue release it runs under, and what it saw: a step it installed, a program it checked, the image it
 * made, and whether an install step failed for good.
 */
final class AttemptObservation extends JournalDto
{
    /**
     * @param  AttemptOperation  $operation
     * @param  int  $queuedVersion
     * @param  int  $number  the attempt's number; 0 for a claim
     * @param  string  $secret
     * @param  string  $release
     * @param  Option<string>  $step  the key of an install step it finished
     * @param  Option<ProgramProbeData>  $probe
     * @param  Option<string>  $imageDigest
     * @param  bool  $hasFailedInstall
     * @param  Option<string>  $output  the end of what was printed before it stopped
     */
    public function __construct(
        public readonly AttemptOperation $operation,
        public readonly int $queuedVersion,
        public readonly int $number,
        public readonly string $secret,
        public readonly string $release,
        public readonly Option $step,
        public readonly Option $probe,
        public readonly Option $imageDigest,
        public readonly bool $hasFailedInstall,
        public readonly Option $output = new None(),
    ) {}

    /**
     * The claim of a build at the version it was queued at.
     */
    public static function claim(int $queuedVersion, string $secret, string $release): self
    {
        return new self(
            AttemptOperation::Claim,
            $queuedVersion,
            0,
            $secret,
            $release,
            None::create(),
            None::create(),
            None::create(),
            false,
        );
    }

    /**
     * The report that the work's attempt finished an install step.
     */
    public static function stepFinished(BuildWork $work, string $stepKey): self
    {
        return self::ofWork($work, AttemptOperation::Checkpoint, new Some($stepKey), None::create(), false);
    }

    /**
     * The report that the work's attempt checked a program.
     */
    public static function checked(BuildWork $work, ProgramProbeData $probe): self
    {
        $report = self::ofWork($work, AttemptOperation::Checkpoint, None::create(), None::create(), false);

        return clone ($report, ['probe' => new Some($probe)]);
    }

    /**
     * The report that the work's attempt made its image.
     */
    public static function built(BuildWork $work, string $imageDigest): self
    {
        return self::ofWork($work, AttemptOperation::Finish, None::create(), new Some($imageDigest), false);
    }

    /**
     * The report that the work's attempt ended without an image, because an install failed for good or it was stopped.
     */
    public static function stopped(BuildWork $work, bool $hasFailedInstall, string $output): self
    {
        $report = self::ofWork($work, AttemptOperation::Finish, None::create(), None::create(), $hasFailedInstall);

        return clone ($report, ['output' => new Some($output)]);
    }

    /**
     * A report of the work's attempt.
     *
     * @param  BuildWork  $work
     * @param  AttemptOperation  $operation
     * @param  Option<string>  $step
     * @param  Option<string>  $imageDigest
     * @param  bool  $hasFailedInstall
     * @return self
     */
    private static function ofWork(
        BuildWork $work,
        AttemptOperation $operation,
        Option $step,
        Option $imageDigest,
        bool $hasFailedInstall,
    ): self {
        return new self(
            $operation,
            0,
            $work->number,
            $work->secret,
            $work->release,
            $step,
            None::create(),
            $imageDigest,
            $hasFailedInstall,
        );
    }

    /**
     * Whether the worker claims the queued build.
     */
    public function claims(): bool
    {
        return $this->operation->is(AttemptOperation::Claim);
    }

    /**
     * Whether the worker reports how far it came and goes on.
     */
    public function continues(): bool
    {
        return $this->operation->is(AttemptOperation::Checkpoint);
    }

    /**
     * The hash the attempt keeps of the worker's secret.
     */
    public function secretHash(): string
    {
        return hash('sha256', $this->secret);
    }
}
