<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers;
use App\Engine\Drivers\Contracts\FileWatcher;
use Override;

/**
 * Claude of a native agent that Claude Code started itself with its Agent tool.
 */
final readonly class NativeDriver extends Drivers\NativeDriver
{
    #[Override]
    public static function key(): string
    {
        return 'claude.native';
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
