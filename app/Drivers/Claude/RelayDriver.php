<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers;
use App\Engine\Drivers\Contracts\FileWatcher;
use Override;

/**
 * Claude of a subagent on the user's machine: one `claude --print` for each prompt, on one session.
 */
final readonly class RelayDriver extends Drivers\RelayDriver
{
    #[Override]
    public static function key(): string
    {
        return 'claude.local-print';
    }

    #[Override]
    public static function provider(): string
    {
        return ClaudeAccountProvider::class;
    }

    #[Override]
    public function fileWatcher(): FileWatcher
    {
        return new ClaudeHookWatcher();
    }

    #[Override]
    public static function sessionKey(): string
    {
        return StreamJsonDriver::key();
    }
}
