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
 * What a known machine sends about itself and where it came from.
 */
final class MachineConnectionData extends CommandData
{
    /**
     * @param  string  $door
     * @param  string  $caller
     * @param  string  $version
     * @param  int  $protocol
     * @param  string  $system
     * @param  string  $docker
     * @param  int  $places
     * @param  int  $memoryBytes
     * @param  int  $diskBytes
     * @param  Option<string>  $updateRefused
     * @param  bool  $hasYes
     * @param  Option<int>  $clock  the time on the machine
     * @param  Option<bool>  $attended  whether somebody works there, from protocol 2 on
     * @param  Option<bool>  $byItself  whether tests nobody named it for may come, from protocol 2 on
     * @param  Option<int>  $heardAt  when the service heard it
     */
    public function __construct(
        #[In('front', 'network')]
        public readonly string $door,
        #[Max(45)]
        public readonly string $caller,
        #[Max(40)]
        public readonly string $version,
        #[IntegerType, Min(1), Max(2147483647)]
        public readonly int $protocol,
        #[Max(20)]
        public readonly string $system,
        #[In('on', 'off', 'missing')]
        public readonly string $docker,
        #[IntegerType, Min(0), Max(65535)]
        public readonly int $places,
        #[IntegerType, Min(0)]
        public readonly int $memoryBytes,
        #[IntegerType, Min(0)]
        public readonly int $diskBytes,
        #[Max(200)]
        public readonly Option $updateRefused,
        public readonly bool $hasYes,
        #[IntegerType, Min(0)]
        public readonly Option $clock = new None(),
        public readonly Option $attended = new None(),
        public readonly Option $byItself = new None(),
        #[IntegerType, Min(0)]
        public readonly Option $heardAt = new None(),
    ) {}
}
