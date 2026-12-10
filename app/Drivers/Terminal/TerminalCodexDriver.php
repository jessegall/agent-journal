<?php

declare(strict_types=1);

namespace App\Drivers\Terminal;

use App\Drivers\Codex\CodexDriver;
use App\Drivers\Concerns\MirrorsContainerDriver;
use App\Drivers\Concerns\RunsInTerminals;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\Contracts\TerminalDriver;
use App\Drivers\DriverKey;

/**
 * Codex run by the owner in a terminal on a host machine: that terminal runs it, and the journal holds its work for
 * it.
 *
 * @deprecated
 */
final readonly class TerminalCodexDriver implements TerminalDriver
{
    use MirrorsContainerDriver;
    use RunsInTerminals;

    public function __construct(private CodexDriver $containerDriver) {}

    public function key(): DriverKey
    {
        return DriverKey::fromString('terminal-codex');
    }

    public function hostCommand(): string
    {
        return 'codex';
    }

    public function defaultModel(): string
    {
        return 'gpt-6.2-sol';
    }

    private function containerDriver(): ContainerDriver
    {
        return $this->containerDriver;
    }
}
