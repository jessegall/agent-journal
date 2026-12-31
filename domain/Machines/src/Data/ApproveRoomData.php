<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * The room the machine reported when its owner said yes to it.
 */
final class ApproveRoomData extends CommandData
{
    public function __construct(
        #[IntegerType, Min(1), Max(65535)]
        public readonly int $places,
        #[IntegerType, Min(1)]
        public readonly int $memoryBytes,
        #[IntegerType, Min(1)]
        public readonly int $diskBytes,
    ) {}
}
