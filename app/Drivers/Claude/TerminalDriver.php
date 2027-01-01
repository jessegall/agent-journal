<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\Concerns\CleansUpCopy;
use App\Drivers\TerminalProcessLauncher;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Contracts;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Contracts\DriverListener;
use App\Engine\Drivers\Contracts\FileWatcher;
use App\Engine\Drivers\Contracts\HookLog;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\Dto\UsageReporting;
use App\Engine\Drivers\Enums\BusyPeriod;
use App\Engine\Drivers\Enums\DeliveryMethod;
use App\Engine\Drivers\Enums\RunLifetime;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * Claude as its own driver in a terminal: its hooks report what it does, and its Stop hook ends each turn.
 */
final readonly class TerminalDriver implements Contracts\LaunchableDriver, Contracts\TerminalDriver
{
    use CleansUpCopy;

    public function __construct(private DriverLauncher $launcher, private HookLog $hookLog) {}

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
    public static function sessionKey(): string
    {
        return self::key();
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
    public static function settingsNote(): Option
    {
        return new None();
    }

    #[Override]
    public static function usageReporting(): UsageReporting
    {
        return new UsageReporting(
            withoutTokens: new Some('No turn total: Claude in a terminal prints no result line.'),
        );
    }

    #[Override]
    public static function busyWhile(): BusyPeriod
    {
        return BusyPeriod::Terminal;
    }

    #[Override]
    public static function lifetime(): RunLifetime
    {
        return RunLifetime::Session;
    }

    #[Override]
    public static function driverOn(AccountContract $account): Option
    {
        $signsInHere = $account->isLocal || $account->provider->signIn()->worksOnOtherMachines();

        return Option::when($signsInHere, $account->provider->terminalDriver());
    }

    #[Override]
    public static function worksInAgentContainer(): bool
    {
        return false;
    }

    #[Override]
    public static function deliveryMethods(): array
    {
        return [DeliveryMethod::BackgroundHook, DeliveryMethod::Channel, DeliveryMethod::Typing];
    }

    #[Override]
    public static function signsInWithHeldAccounts(): bool
    {
        return true;
    }

    #[Override]
    public static function resumesSessions(): bool
    {
        return true;
    }

    #[Override]
    public static function modelLine(string $model): string
    {
        return __('core.drivers.claude.terminal.model_line', ['model' => $model]);
    }

    #[Override]
    public static function effortLine(string $effort): string
    {
        return __('core.drivers.claude.terminal.effort_line', ['effort' => $effort]);
    }

    #[Override]
    public static function compactWindowLine(int $window): Option
    {
        $size = $window === 0 ? 'auto' : $window;

        return new Some(__('core.drivers.claude.terminal.compact_window_line', ['size' => $size]));
    }
}
