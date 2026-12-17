<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\TerminalProcessLauncher;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Contracts\DriverListener;
use App\Engine\Drivers\Contracts\FileWatcher;
use App\Engine\Drivers\Contracts\HookLog;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\Contracts\TerminalProgram;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\Enums\DeliveryMethod;
use App\Engine\Sessions\Models\DriverRun;
use Override;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Claude as its own program in a terminal: its hooks report what it does, and its Stop hook ends each turn.
 */
final readonly class TerminalDriver implements TerminalProgram
{
    public function __construct(private ProgramLauncher $launcher, private HookLog $hookLog) {}

    #[Override]
    public function start(DriverStartOptions $start, DriverListener $events): RunningDriver
    {
        return new TerminalRun($this->launcher, $this->hookLog, $start, $events);
    }

    #[Override]
    public static function key(): string
    {
        return 'claude.terminal';
    }

    #[Override]
    public static function provider(): string
    {
        return ClaudeAccountProvider::class;
    }

    #[Override]
    public function mark(): DriverMarkData
    {
        return new ClaudeAccountProvider()->mark();
    }

    #[Override]
    public function fileWatcher(): FileWatcher
    {
        return new ClaudeHookWatcher();
    }

    #[Override]
    public static function processLauncher(): string
    {
        return TerminalProcessLauncher::class;
    }

    #[Override]
    public static function offlineNotice(): Option
    {
        return Some::create(__('core.drivers.terminal_offline_notice'));
    }

    #[Override]
    public static function settingsNote(): Option
    {
        return Some::create(__('core.drivers.terminal_settings_note'));
    }

    #[Override]
    public static function busyNotice(DriverRun $run): Option
    {
        return Option::fromValue(__('core.drivers.busy_terminal_open'))->filter($run->isActive(...));
    }

    #[Override]
    public static function driverOn(Account $account): Option
    {
        return Option::fromValue($account->provider->terminalDriver())->filter($account->isLocal(...));
    }

    #[Override]
    public static function endsProcessesWithContainer(): bool
    {
        return false;
    }

    #[Override]
    public static function stopsTurnInContainer(): bool
    {
        return false;
    }

    #[Override]
    public static function readsUploadsInContainer(): bool
    {
        return false;
    }

    #[Override]
    public static function deliveryMethods(): array
    {
        return [
            DeliveryMethod::Typing,
            DeliveryMethod::Channel,
            DeliveryMethod::BackgroundHook,
        ];
    }

    #[Override]
    public static function signsInWithHeldAccounts(): bool
    {
        return false;
    }
}
