<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerLimit;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Sessions\Dto\SourceImage;
use Carbon\CarbonImmutable;
use Domain\Toolkits\Data\ProgramProbeData;
use Domain\Toolkits\Dto\AvailableProgram;
use Domain\Toolkits\Dto\BuildWork;
use Domain\Toolkits\Dto\ProgramRun;
use Domain\Toolkits\Enums\ProbeStatus;
use Generator;
use Illuminate\Support\Str;

/**
 * Proves that an image works before an agent gets it: the driver's own program first, then every command name it offers,
 * each run once in a short container of its own without network, files or secrets.
 */
final readonly class ToolkitProbeRunner
{
    /**
     * The script.
     */
    private const string SCRIPT = '/usr/local/bin/journal-check-program';

    /**
     * The seconds limit.
     */
    private const int SECONDS_LIMIT = 15;

    /**
     * The most output all checks of an image keep together.
     */
    private const int BYTE_LIMIT = 64 * 1024;

    public function __construct(private ShortLivedContainerRunner $runner) {}

    /**
     * The checks of the image, each given as it ends; none follow an essential one that does not pass.
     *
     * @param  SourceImage  $image
     * @param  BuildWork  $work
     * @param  string  $driverProgram
     * @return Generator<int, ProgramProbeData>
     */
    public function verify(SourceImage $image, BuildWork $work, string $driverProgram): Generator
    {
        $bytesLeft = self::BYTE_LIMIT;

        $programs = [
            AvailableProgram::ofDriver($driverProgram),
            ...$work->programs,
        ];

        foreach ($programs as $program) {
            $run = $this->runOf($program, $image, $work->deadline);
            $probe = ProgramProbeData::ofRun($program, $run, $bytesLeft);
            $bytesLeft -= $probe->tail->map(strlen(...))->getOrElse(0);

            yield $probe;

            if ($probe->isEssential && $probe->status->isNot(ProbeStatus::Passed)) {
                return;
            }
        }
    }

    /**
     * Runs the program once, for as long as the build's time and the limit of one check allow.
     */
    private function runOf(AvailableProgram $program, SourceImage $image, CarbonImmutable $deadline): ProgramRun
    {
        $startedAt = CarbonImmutable::now();
        $secondsLeft = (int) $startedAt->diffInSeconds($deadline);

        if ($secondsLeft < 1) {
            return ProgramRun::notStarted();
        }

        $printed = [];
        $seconds = min(self::SECONDS_LIMIT, $secondsLeft);
        $start = self::startOf($program, $image);

        $exitCode = $this->runner->probeImage($start, $seconds, static function (string $piece) use (&$printed): void {
            $printed[] = $piece;
        });

        $elapsedMs = (int) $startedAt->diffInMilliseconds(CarbonImmutable::now());

        return ProgramRun::from([
            'isStarted' => true,
            'exitCode' => $exitCode,
            'elapsedMs' => $elapsedMs,
            'printed' => implode($printed),
        ]);
    }

    /**
     * The container that runs the program once through the image's own check script.
     */
    private static function startOf(AvailableProgram $program, SourceImage $image): ContainerStart
    {
        $id = (string) Str::ulid();

        return ContainerStart::from([
            'image' => $image->digest,
            'name' => 'journal-check-'.Str::lower($id),
            'command' => [
                self::SCRIPT,
                $program->name,
                $program->path,
                ...$program->arguments,
            ],
            'limit' => ContainerLimit::of(1.0, 1),
        ]);
    }
}
