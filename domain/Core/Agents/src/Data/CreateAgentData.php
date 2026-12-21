<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Drivers\Casts\DriverKeyCast;
use App\Engine\Drivers\Contracts\Driver;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Optional;

/**
 * What a new agent is made with.
 */
final class CreateAgentData extends CommandData
{
    /**
     * @param  string|Optional  $name
     * @param  class-string<Driver>  $driver
     * @param  string  $model
     * @param  string  $effort
     * @param  string|Optional  $role  what it is there for, such as Code reviewer
     */
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string|Optional $name,
        #[Max(64)]
        #[WithCast(DriverKeyCast::class)]
        public readonly string $driver,
        #[Max(64)]
        public readonly string $model,
        #[Max(16)]
        public readonly string $effort,
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string|Optional $role = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  class-string<Driver>  $driver
     * @param  string  $model
     * @param  string  $effort
     * @param  string|Optional  $name
     * @param  string|Optional  $role
     * @return static
     */
    public static function new(
        string $driver,
        string $model,
        string $effort,
        string|Optional $name = new Optional(),
        string|Optional $role = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
