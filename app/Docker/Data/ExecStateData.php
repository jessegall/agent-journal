<?php

declare(strict_types=1);

namespace App\Docker\Data;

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
        public readonly bool $running,
        public readonly int|null $exitCode,
    ) {}
}
