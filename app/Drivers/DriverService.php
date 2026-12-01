<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Contracts\AgentDriver;
use App\Drivers\Exceptions\DriverUnknown;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Container\Container;

/**
 * The drivers the journal has, as journal.drivers lists them, found by their key.
 */
final readonly class DriverService
{
    /**
     * @param  list<class-string<AgentDriver>>  $drivers
     */
    public function __construct(
        private Container $container,
        #[Config('journal.drivers')]
        private array $drivers,
    ) {}

    /**
     * @return list<AgentDriver>
     */
    public function all(): array
    {
        return array_map(fn (string $driver) => $this->container->make($driver), $this->drivers);
    }

    /**
     * @throws DriverUnknown
     */
    public function get(string $key): AgentDriver
    {
        foreach ($this->all() as $driver) {
            if ($driver->key() === $key) {
                return $driver;
            }
        }

        throw DriverUnknown::forKey($key);
    }
}
