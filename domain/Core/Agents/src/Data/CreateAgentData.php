<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Drivers\Contracts\Driver;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * What a new agent is made with.
 */
final class CreateAgentData extends Data
{
    /**
     * @param  class-string<Driver>  $driver
     */
    public function __construct(
        #[Max(120)]
        public readonly string|Optional $name,
        #[Max(64)]
        public readonly string $driver,
        #[Max(64)]
        public readonly string $model,
        #[Max(16)]
        public readonly string $effort,
    ) {}
}
