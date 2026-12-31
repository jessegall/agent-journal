<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers;
use App\Drivers\JsonLine;
use App\Engine\Drivers\Contracts\FileWatcher;
use App\Engine\Drivers\Dto\UsageReporting;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * Codex of an agent on the user's machine: one `codex exec` for each prompt, on one thread.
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
    public static function usageReporting(): UsageReporting
    {
        return new UsageReporting();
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

    /**
     * Codex names its limits in no line of the stream; the hooks of its runs carry them.
     */
    #[Override]
    protected function limitsIn(JsonLine $line): array
    {
        return [];
    }

    #[Override]
    protected function tokensIn(JsonLine $line): Option
    {
        $event = new ExecEvent($line);

        if ($event->isTurnCompleted()) {
            return new Some($event->usedTokens());
        }

        return new None();
    }
}
