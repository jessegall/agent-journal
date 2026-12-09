<?php

declare(strict_types=1);

namespace Tests\Support\Drivers;

use App\Drivers\Claude\ClaudeDriver;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\Contracts\DriverProtocol;
use App\Drivers\DriverKey;
use App\Drivers\Kept\KeptDriver;

/**
 * Claude Code as it will be once its stream is qualified: the real Claude driver under its own key, taking kept turns,
 * so a test can run the driver owner against a recorded Claude Code.
 */
final readonly class KeptClaudeDriver extends KeptDriver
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
