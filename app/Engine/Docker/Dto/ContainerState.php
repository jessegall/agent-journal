<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use Spatie\LaravelData\Attributes\MapInputName;

/**
 * A container's state as Docker inspects it: whether it runs, and the code it exited with once it stopped.
 */
final class ContainerState extends JournalDto
{
    /**
     * @param  bool  $isRunning
     * @param  int  $exitCode
     * @param  string  $status
     * @param  string  $startedAt
     * @param  bool  $isOutOfMemory  whether a program in it was ended for going beyond its memory
     */
    public function __construct(
        #[MapInputName('Running')]
        public readonly bool $isRunning,
        #[MapInputName('ExitCode')]
        public readonly int $exitCode,
        #[MapInputName('Status')]
        public readonly string $status,
        #[MapInputName('StartedAt')]
        public readonly string $startedAt,
        #[MapInputName('OOMKilled')]
        public readonly bool $isOutOfMemory = false,
    ) {}
}
