<?php

declare(strict_types=1);

namespace Tests\Support\Drivers;

use App\Drivers\Claude\ClaudeDriver;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\Contracts\DriverProtocol;
use App\Drivers\DriverKey;
use App\Drivers\Kept\KeptDriver;

/**
 * The Claude driver taking kept turns under Claude's own key, a mock of it so a test can run the driver owner
 * against a recorded Claude Code on the agents the test journal starts.
 */
final readonly class KeptClaudeMock extends KeptDriver
{
    public function __construct(private ClaudeDriver $claude) {}

    public function key(): DriverKey
    {
        return $this->claude->key();
    }

    public function label(): string
    {
        return $this->claude->label();
    }

    protected function containerDriver(): ContainerDriver&DriverProtocol
    {
        return $this->claude;
    }
}
