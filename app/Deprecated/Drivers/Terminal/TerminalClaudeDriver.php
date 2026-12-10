<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Terminal;

use App\Deprecated\Drivers\Claude\ClaudeDriver;
use App\Deprecated\Drivers\Concerns\MirrorsContainerDriver;
use App\Deprecated\Drivers\Concerns\RunsInTerminals;
use App\Deprecated\Drivers\Contracts\ContainerDriver;
use App\Deprecated\Drivers\Contracts\TerminalDriver;
use App\Deprecated\Drivers\DriverKey;

/**
 * Claude Code run by the owner in a terminal on a host machine: that terminal runs it, and the journal holds its work for
 * it.
 *
 * @deprecated
 */
final readonly class TerminalClaudeDriver implements TerminalDriver
{
    use MirrorsContainerDriver;
    use RunsInTerminals;

    public function __construct(private ClaudeDriver $containerDriver) {}

    public function key(): DriverKey
    {
        return DriverKey::fromString('terminal-claude');
    }

    public function hostCommand(): string
    {
        return 'claude';
    }

    public function defaultModel(): string
    {
        return 'sonnet';
    }

    private function containerDriver(): ContainerDriver
    {
        return $this->containerDriver;
    }
}
