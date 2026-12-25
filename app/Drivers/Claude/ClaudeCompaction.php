<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Drivers\DriverStartOptions;

/**
 * Tells Claude Code after how many tokens to compact its context.
 */
final readonly class ClaudeCompaction
{
    private const string VARIABLE = 'CLAUDE_CODE_AUTO_COMPACT_WINDOW';

    /**
     * The start with its window in the environment, when it names one.
     */
    public static function appliedTo(DriverStartOptions $start): DriverStartOptions
    {
        if ($start->compactWindow === 0) {
            return $start;
        }

        return $start->withEnvironment(
            new EnvironmentVariableBag()->with(self::VARIABLE, (string) $start->compactWindow),
        );
    }
}
