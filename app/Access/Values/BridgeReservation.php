<?php

declare(strict_types=1);

namespace App\Access\Values;

use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * What the shell bridge may run for one admitted shell call: the admission, bound to the exact command the driver
 * will run, the folder it runs in, its dialect and the native call that asked; the hook registers it with the local
 * runner before the driver runs the command, and the bridge's shell claims it once.
 */
#[MapOutputName(SnakeCaseMapper::class)]
final class BridgeReservation extends Data
{
    public function __construct(
        public readonly string $admissionId,
        public readonly string $command,
        #[MapOutputName('cwd')]
        public readonly string $workingFolder,
        public readonly string $dialect,
        public readonly string $callId,
    ) {}
}
