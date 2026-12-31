<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\KeepProgram;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Machines\Commands\MachineCommand;

/**
 * Keeps the digests of a verified release of the machine program.
 *
 * @extends MachineCommand<void>
 */
#[InternalCommand]
final readonly class KeepProgramCommand extends MachineCommand
{
    /**
     * @param  string  $version
     * @param  string  $listDigest
     * @param  array<string, string>  $digests
     */
    public function __construct(
        public string $version,
        public string $listDigest,
        public array $digests,
    ) {}
}
