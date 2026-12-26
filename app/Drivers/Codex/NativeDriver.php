<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers;
use App\Engine\Drivers\Contracts\FileWatcher;
use Override;

/**
 * Codex of a native agent that Codex started itself in a thread of its own.
 */
final readonly class NativeDriver extends Drivers\NativeDriver
{
    #[Override]
    public static function key(): string
    {
        return 'codex.native';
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
