<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * Where the second program that knocked with a machine's key came from.
 */
final class MachineTwiceData extends CommandData
{
    public function __construct(
        #[In('front', 'network')]
        public readonly string $door,
        #[Max(45)]
        public readonly string $caller,
    ) {}
}
