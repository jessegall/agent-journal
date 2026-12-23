<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers;
use App\Engine\Drivers\Contracts\FileWatcher;
use Override;

/**
 * Codex of a subagent on the user's machine: one `codex exec` for each prompt, on one thread.
 */
final readonly class RelayDriver extends Drivers\RelayDriver
{
    #[Override]
    public static function key(): string
    {
        return 'codex.local-exec';
    }

    #[Override]
    public static function provider(): string
    {
        return CodexAccountProvider::class;
    }

    #[Override]
    public function fileWatcher(): FileWatcher
    {
        return new CodexPatchWatcher();
    }

    #[Override]
    public static function sessionKey(): string
    {
        return AppServerDriver::key();
    }
}
