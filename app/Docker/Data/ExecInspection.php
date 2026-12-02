<?php

declare(strict_types=1);

namespace App\Docker\Data;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\StudlyCaseMapper;

/**
 * What the daemon says of one exec: whether it still runs, and the code it ended with once it no longer does.
 */
#[MapInputName(StudlyCaseMapper::class)]
final class ExecInspection extends Data
{
    public function __construct(
        #[MapInputName('Running')]
        public readonly bool $isRunning,
        public readonly int|null $exitCode,
        public readonly int $pid,
    ) {}

    public function hasEnded(): bool
    {
        return ! $this->isRunning && $this->exitCode !== null;
    }
}
