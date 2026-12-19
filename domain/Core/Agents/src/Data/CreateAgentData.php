<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Casts\DriverKeyCast;
use App\Engine\Drivers\Contracts\Driver;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Optional;

/**
 * What a new agent is made with.
 */
final class CreateAgentData extends JournalData
{
    /**
     * @param  string|Optional  $name
     * @param  class-string<Driver>  $driver
     * @param  string  $model
     * @param  string  $effort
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
    ) {}

    /**
     * An agent on the driver, model and effort, with the name or the one it is given.
     *
     * @param  string|Optional  $name
     * @param  class-string<Driver>|string  $driver  the driver's class or key
     * @param  string  $model
     * @param  string  $effort
     * @return self
     */
    public static function of(string|Optional $name, string $driver, string $model, string $effort): self
    {
        return self::from([
            'name' => $name,
            'driver' => $driver,
            'model' => $model,
            'effort' => $effort,
        ]);
    }
}
