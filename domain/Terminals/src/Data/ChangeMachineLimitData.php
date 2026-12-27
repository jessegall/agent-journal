<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * The number of agents the owner allows on the machine at once.
 */
final class ChangeMachineLimitData extends CommandData
{
    public const int MAX_AGENTS = 100;

    public function __construct(
        #[Min(1), Max(self::MAX_AGENTS)]
        public readonly int $agentsAtOnce,
    ) {}
}
