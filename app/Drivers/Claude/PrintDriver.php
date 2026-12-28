<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\OneShotDriver;
use App\Engine\Drivers\Contracts\DriverListener;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\Contracts\WithoutArtifacts;
use App\Engine\Drivers\DriverStartOptions;
use Override;

/**
 * Claude as plain `claude --print`: one call for each prompt, its hooks reporting what it does and its printed answer
 * closing the turn.
 */
final readonly class PrintDriver extends OneShotDriver implements WithoutArtifacts
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function start(DriverStartOptions $start, DriverListener $events): RunningDriver
    {
        return parent::start(ClaudeCompaction::appliedTo($start), $events);
    }

    #[Override]
    protected static function runClass(): string
    {
        return PrintRun::class;
    }

    #[Override]
    public static function key(): string
    {
        return 'claude.hooks';
    }

    #[Override]
    public static function provider(): string
    {
        return ClaudeAccountProvider::class;
    }
}
