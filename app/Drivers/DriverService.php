<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Accounts\Enums\SignInMethod;
use App\Accounts\Exceptions\SignInRefused;
use App\Drivers\Contracts\AgentDriver;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\Contracts\DriverProtocol;
use App\Drivers\Contracts\SignInProtocol;
use App\Drivers\Contracts\TerminalDriver;
use App\Drivers\Exceptions\DriverUnknown;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Container\Container;
use PhpOption\Option;

/**
 * The drivers the journal has, as journal.drivers lists them, found by their key.
 */
final readonly class DriverService
{
    /**
     * @param  list<class-string<ContainerDriver>>  $containerDrivers
     * @param  list<class-string<TerminalDriver>>  $terminalDrivers
     */
    public function __construct(
        private Container $container,
        #[Config('journal.drivers')]
        private array $containerDrivers,
        #[Config('journal.terminal_drivers')]
        private array $terminalDrivers,
    ) {}

    /**
     * Every driver: those whose runs the journal starts in containers, then those whose sessions run in a terminal.
     *
     * @return list<AgentDriver>
     */
    public function all(): array
    {
        $containers = $this->containerDrivers();
        $terminals = $this->terminalDrivers();

        return [
            ...$containers,
            ...$terminals,
        ];
    }

    /**
     * The drivers whose runs are containers the journal starts.
     *
     * @return list<ContainerDriver>
     */
    public function containerDrivers(): array
    {
        return array_map(fn (string $driver) => $this->container->make($driver), $this->containerDrivers);
    }

    /**
     * The container drivers that hold accounts of their own: the ones accounts sign in to and images are built for; a
     * kept driver runs as one of them, on its accounts and image.
     *
     * @return list<ContainerDriver>
     */
    public function accountDrivers(): array
    {
        $drivers = array_filter($this->containerDrivers(), self::isAccountDriver(...));

        return array_values($drivers);
    }

    /**
     * @return list<TerminalDriver>
     */
    public function terminalDrivers(): array
    {
        return array_map(fn (string $driver) => $this->container->make($driver), $this->terminalDrivers);
    }

    /**
     * Whether a container driver has the key, as one that runs only in local development may not.
     */
    public function hasContainerDriver(DriverKey $key): bool
    {
        return array_any($this->containerDrivers(), fn (ContainerDriver $driver) => $driver->key()->equals($key));
    }

    /**
     * The container driver of the key: an account's or a container run's.
     *
     * @throws DriverUnknown when no container driver has the key
     */
    public function containerDriver(DriverKey $key): ContainerDriver
    {
        foreach ($this->containerDrivers() as $driver) {
            if ($driver->key()->equals($key)) {
                return $driver;
            }
        }

        throw DriverUnknown::forKey($key->key);
    }

    /**
     * @throws DriverUnknown
     */
    public function get(DriverKey $key): AgentDriver
    {
        foreach ($this->all() as $driver) {
            if ($driver->key()->equals($key)) {
                return $driver;
            }
        }

        throw DriverUnknown::forKey($key->key);
    }

    /**
     * The protocol of the driver of the key when it can be kept between turns; none for a driver that runs a container
     * per turn or in a terminal.
     *
     * @return Option<DriverProtocol>
     */
    public function keptProtocolOf(DriverKey $key): Option
    {
        $driver = Option::fromValue($this->get($key));

        /**
         * @var Option<DriverProtocol> $kept
         */
        $kept = $driver->filter(self::takesKeptTurns(...));

        return $kept;
    }

    /**
     * Whether accounts sign in to the driver itself rather than to a driver it runs as.
     */
    private static function isAccountDriver(ContainerDriver $driver): bool
    {
        return $driver->accountsDriver()->equals($driver->key());
    }

    private static function takesKeptTurns(AgentDriver $driver): bool
    {
        return $driver instanceof DriverProtocol && $driver->takesKeptTurns();
    }

    /**
     * The terminal driver run by the command on the host machine, such as claude.
     *
     * @throws DriverUnknown when no terminal driver runs that command
     */
    public function terminalOfHostCommand(string $command): TerminalDriver
    {
        foreach ($this->terminalDrivers() as $driver) {
            if ($this->usesHostCommand($driver, $command)) {
                return $driver;
            }
        }

        throw DriverUnknown::forKey($command);
    }

    /**
     * The driver's way to sign in by the method.
     *
     * @throws DriverUnknown
     * @throws SignInRefused
     */
    public function signInProtocolOf(DriverKey $key, SignInMethod $method): SignInProtocol
    {
        $driver = $this->containerDriver($key);

        foreach ($driver->signInProtocols() as $protocol) {
            if ($this->usesSignInMethod($protocol, $method)) {
                return $protocol;
            }
        }

        throw SignInRefused::methodUnavailable($driver->label(), $method);
    }

    private function usesHostCommand(TerminalDriver $driver, string $command): bool
    {
        return $driver->hostCommand() === $command;
    }

    private function usesSignInMethod(
        SignInProtocol $protocol,
        SignInMethod $method,
    ): bool {
        return $protocol->method() === $method;
    }
}
