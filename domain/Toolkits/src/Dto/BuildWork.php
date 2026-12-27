<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalDto;
use Carbon\CarbonImmutable;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Dto\Builders\BuildWorkBuilder;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The work of the attempt a worker won: the build and attempt, the secret and release it reports with, the driver and
 * platform, the install steps and the Dockerfile lines in build order, the programs the image offers with their paths,
 * the commands the agent image already holds, and when the work's time is up.
 */
#[Buildable]
final class BuildWork extends JournalDto
{
    use BuildWorkBuilder;

    /**
     * @param  string  $buildId
     * @param  int  $number
     * @param  string  $secret
     * @param  string  $release
     * @param  string  $provider
     * @param  string  $platform
     * @param  list<FrozenEntryData>  $steps
     * @param  list<FrozenEntryData>  $lineSteps  the steps of Dockerfile lines
     * @param  array<string, string>  $exports
     * @param  list<AvailableProgram>  $programs  every command name the image offers, also those it already held
     * @param  list<string>  $baseCommands
     * @param  CarbonImmutable  $deadline
     */
    public function __construct(
        #[Ulid]
        public readonly string $buildId,
        public readonly int $number,
        public readonly string $secret,
        public readonly string $release,
        public readonly string $provider,
        public readonly string $platform,
        public readonly array $steps,
        public readonly array $lineSteps,
        public readonly array $exports,
        public readonly array $programs,
        public readonly array $baseCommands,
        public readonly CarbonImmutable $deadline,
    ) {}

    /**
     * The worker that does it.
     */
    public function worker(): BuildWorker
    {
        return new BuildWorker($this->secret, $this->release);
    }

    /**
     * The Dockerfile lines of each step of lines, in build order.
     *
     * @return list<string>
     */
    public function lines(): array
    {
        return array_map(static fn (FrozenEntryData $step): string => $step->stepLines(), $this->lineSteps);
    }
}
