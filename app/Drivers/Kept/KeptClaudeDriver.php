<?php

declare(strict_types=1);

namespace App\Drivers\Kept;

use App\Drivers\Claude\ClaudeDriver;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\Contracts\DriverProtocol;
use App\Drivers\DriverKey;

/**
 * Claude Code with its stream kept running between turns, qualified in the Claude agent image; chosen beside the
 * Claude driver that runs a container per turn.
 */
final readonly class KeptClaudeDriver extends KeptDriver
{
    public function __construct(private ClaudeDriver $claude) {}

    public function key(): DriverKey
    {
        return DriverKey::fromString('kept-claude');
    }

    public function label(): string
    {
        return 'Claude Code, kept running';
    }

    protected function containerDriver(): ContainerDriver&DriverProtocol
    {
        return $this->claude;
    }
}
