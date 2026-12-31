<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\OneShotDriver;
use App\Engine\Drivers\Dto\UsageReporting;
use Override;

/**
 * Codex as `codex exec`: one driver call for each prompt, the first opening a thread and each later one resuming it.
 */
final readonly class ExecDriver extends OneShotDriver
{
    #[Override]
    protected static function runClass(): string
    {
        return ExecRun::class;
    }

    #[Override]
    public static function usageReporting(): UsageReporting
    {
        return new UsageReporting();
    }

    #[Override]
    public static function key(): string
    {
        return 'codex.exec';
    }

    #[Override]
    public static function provider(): string
    {
        return CodexAccountProvider::class;
    }
}
