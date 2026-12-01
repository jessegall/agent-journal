<?php

declare(strict_types=1);

namespace App\Agents;

use App\Drivers\Contracts\AgentDriver;
use App\Drivers\DriverService;
use App\Support\Inputs\NamedReadPaths;

/**
 * Checks a session's native file and shell tools against the account login mounted into its container: the program
 * reads it itself, but the agent's tools never read, change or name it.
 */
final readonly class CheckProtectedResources
{
    public function __construct(private DriverService $drivers) {}

    public function refusesRead(string $sessionId, NamedReadPaths $read): bool
    {
        foreach ($read->paths as $path) {
            if ($this->isLogin($path)) {
                return true;
            }
        }

        return false;
    }

    public function refusesChange(string $path): bool
    {
        return $this->isLogin($path);
    }

    public function refusesCommand(string $sessionId, string $command, string $workFolder): bool
    {
        foreach ($this->logins() as $login) {
            if (str_contains($command, basename($login))) {
                return true;
            }
        }

        return false;
    }

    private function isLogin(string $path): bool
    {
        return in_array($path, $this->logins(), true);
    }

    /**
     * @return list<string>
     */
    private function logins(): array
    {
        return array_map(fn (AgentDriver $driver) => $driver->credentialsFile(), $this->drivers->all());
    }
}
