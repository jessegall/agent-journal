<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * One event about the room of a machine.
 */
final class MachineRoomReportData extends CommandData
{
    public function __construct(
        #[IntegerType, Min(0)]
        public readonly int $number,
        #[IntegerType, Min(0), Max(65535)]
        public readonly int $places,
        #[In('on', 'off', 'missing')]
        public readonly string $docker,
        #[IntegerType, Min(0)]
        public readonly int $freeMemoryBytes = 0,
        #[IntegerType, Min(0)]
        public readonly int $freeDiskBytes = 0,
    ) {}
}
