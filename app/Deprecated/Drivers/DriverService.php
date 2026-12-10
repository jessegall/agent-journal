<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers;

use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Accounts\Exceptions\SignInRefused;
use App\Deprecated\Drivers\Contracts\AgentDriver;
use App\Deprecated\Drivers\Contracts\ContainerDriver;
use App\Deprecated\Drivers\Contracts\SignInProtocol;
use App\Deprecated\Drivers\Contracts\TerminalDriver;
use App\Deprecated\Drivers\Exceptions\DriverUnknown;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Container\Container;
use App\Deprecated\Drivers\DriverKey;

/**
 * The drivers the journal has, as journal.drivers lists them, found by their key.
 *
 * @deprecated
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
     * The two driver lists as configured, in order; what a browser's kept driver list is checked against.
     *
     * @return array{list<class-string<ContainerDriver>>, list<class-string<TerminalDriver>>}
     */
    public function declaration(): array
    {
        return [$this->containerDrivers, $this->terminalDrivers];
    }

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
     * The drivers whose runs are containers the journal starts: the ones accounts sign in to and images are built for.
     *
     * @return list<ContainerDriver>
     */
    public function containerDrivers(): array
    {
        return array_map(fn (string $driver) => $this->container->make($driver), $this->containerDrivers);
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
