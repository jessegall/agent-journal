<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Accounts\Enums\SignInMethod;
use App\Accounts\Exceptions\SignInRefused;
use App\Drivers\Contracts\AgentDriver;
use App\Drivers\Contracts\SignInProtocol;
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

    /**
     * The driver's way to sign in by the method.
     *
     * @throws DriverUnknown
     * @throws SignInRefused
     */
    public function signInProtocolOf(string $key, SignInMethod $method): SignInProtocol
    {
        $driver = $this->get($key);

        foreach ($driver->signInProtocols() as $protocol) {
            if ($protocol->method() === $method) {
                return $protocol;
            }
        }

        throw SignInRefused::methodUnavailable($driver->label(), $method);
    }
}
