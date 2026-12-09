<?php

declare(strict_types=1);

namespace App\Drivers\Kept;

use App\Drivers\Codex\CodexDriver;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\Contracts\DriverProtocol;
use App\Drivers\DriverKey;

/**
 * Codex with its app server kept running between turns, qualified in the Codex agent image; chosen beside the Codex
 * driver that runs a container per turn.
 */
final readonly class KeptCodexDriver extends KeptDriver
{
    public function __construct(private CodexDriver $codex) {}

    public function key(): DriverKey
    {
        return DriverKey::fromString('kept-codex');
    }

    public function label(): string
    {
        return 'Codex, kept running';
    }

    protected function containerDriver(): ContainerDriver&DriverProtocol
    {
        return $this->codex;
    }
}
