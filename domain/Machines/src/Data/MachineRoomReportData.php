<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * One event about the room of a machine.
 */
final class MachineRoomReportData extends CommandData
{
    /**
     * @param  int  $number
     * @param  int  $places
     * @param  string  $docker
     * @param  int  $freeMemoryBytes
     * @param  int  $freeDiskBytes
     * @param  Option<int>  $at  the time on the machine when it told this
     * @param  Option<int>  $heardAt  when the service heard it
     */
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
        #[IntegerType, Min(0)]
        public readonly Option $at = new None(),
        #[IntegerType, Min(0)]
        public readonly Option $heardAt = new None(),
    ) {}
}
