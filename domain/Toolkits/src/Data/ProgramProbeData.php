<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\Builders\ProgramProbeDataBuilder;
use Domain\Toolkits\Dto\AvailableProgram;
use Domain\Toolkits\Dto\ProgramRun;
use Domain\Toolkits\Enums\ProbeStatus;

/**
 * How the check of one program ended: which check it is, whether the build needs it, the tool and the name it checked,
 * where the program was expected and found, how it exited, how long it took and the end of its output.
 */
#[Buildable]
final class ProgramProbeData extends JournalData
{
    use ProgramProbeDataBuilder;

    /**
     * @param  string  $key
     * @param  bool  $isEssential
     * @param  string  $tool
     * @param  string  $alias
     * @param  string  $expectedPath
     * @param  Option<string>  $resolvedPath
     * @param  ProbeStatus  $status
     * @param  Option<int>  $exitCode
     * @param  int  $elapsedMs
     * @param  int  $droppedBytes
     * @param  int  $droppedLines
     * @param  Option<string>  $tail  none when the program printed nothing that fits
     */
    public function __construct(
        public readonly string $key,
        public readonly bool $isEssential,
        public readonly string $tool,
        public readonly string $alias,
        public readonly string $expectedPath,
        public readonly Option $resolvedPath,
        public readonly ProbeStatus $status,
        public readonly Option $exitCode,
        public readonly int $elapsedMs,
        public readonly int $droppedBytes,
        public readonly int $droppedLines,
        public readonly Option $tail = new None(),
    ) {}

    /**
     * The check of a program by one run of it, with the end of its output within the bytes left for it.
     */
    public static function ofRun(AvailableProgram $program, ProgramRun $run, int $bytesLeft): self
    {
        $output = $run->output($bytesLeft);

        return new self(
            "{$program->tool}:{$program->name}",
            $program->isEssential,
            $program->tool,
            $program->name,
            $program->path,
            $run->resolvedPath(),
            $run->status(),
            $run->exitCode,
            $run->elapsedMs,
            $output->droppedBytes,
            $output->droppedLines,
            $output->tail,
        );
    }
}
