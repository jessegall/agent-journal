<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Drivers\Casts\DriverKeyCast;
use App\Engine\Drivers\Contracts\Driver;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\WithCast;

/**
 * The agent a terminal chat starts with: its name, and the driver, model and effort it runs on.
 */
final class TerminalAgentData extends CommandData
{
    /**
     * @param  string  $name
     * @param  class-string<Driver>  $driver
     * @param  string  $model
     * @param  string  $effort
     */
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string $name,
        #[Max(64)]
        #[WithCast(DriverKeyCast::class)]
        public readonly string $driver,
        #[Max(64)]
        public readonly string $model,
        #[Max(16)]
        public readonly string $effort,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $name
     * @param  class-string<Driver>  $driver
     * @param  string  $model
     * @param  string  $effort
     * @return static
     */
    public static function new(string $name, string $driver, string $model, string $effort): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
