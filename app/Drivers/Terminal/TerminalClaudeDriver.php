<?php

declare(strict_types=1);

namespace App\Drivers\Terminal;

use App\Drivers\Claude\ClaudeDriver;
use App\Drivers\Concerns\MirrorsContainerDriver;
use App\Drivers\Concerns\RunsInTerminals;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\Contracts\TerminalDriver;
use App\Drivers\DriverKey;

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
