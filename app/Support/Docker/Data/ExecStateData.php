<?php

declare(strict_types=1);

namespace App\Support\Docker\Data;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\StudlyCaseMapper;

/**
 * Where a command run inside a container stands, as the Engine API inspects it: still running, or its exit code.
 */
#[MapInputName(StudlyCaseMapper::class)]
final class ExecStateData extends Data
{
    public function __construct(
        #[MapInputName('Running')]
        public readonly bool $isRunning,
        public readonly int|null $exitCode,
    ) {}

    /**
     * Whether the command ended and Docker knows its exit code.
     *
     * @phpstan-assert-if-true !null $this->exitCode
     */
    public function hasExited(): bool
    {
        return ! $this->isRunning && $this->exitCode !== null;
    }
}
