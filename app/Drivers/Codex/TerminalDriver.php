<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\Concerns\CleansUpCopy;
use App\Drivers\TerminalProcessLauncher;
use App\Engine\Options\Some;
use App\Engine\Drivers\Dto\UsageReporting;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Contracts;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Contracts\DriverListener;
use App\Engine\Drivers\Contracts\FileWatcher;
use App\Engine\Drivers\Contracts\HookLog;
use App\Engine\Drivers\Contracts\RunningDriver;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Drivers\Enums\BusyPeriod;
use App\Engine\Drivers\Enums\DeliveryMethod;
use App\Engine\Drivers\Enums\RunLifetime;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;

/**
 * Codex as its own driver in a terminal: its hooks report what it does, and its Stop hook ends each turn.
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
        return 'codex.terminal';
    }

    #[Override]
    public static function provider(): string
    {
        return CodexAccountProvider::class;
    }

    #[Override]
    public static function sessionKey(): string
    {
        return self::key();
    }

    #[Override]
    public function mark(): DriverMarkData
    {
        return new CodexAccountProvider()->mark();
    }

    #[Override]
    public function fileWatcher(): FileWatcher
    {
        return new CodexPatchWatcher();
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
            withoutTokens: new Some('No turn total: Codex in a terminal prints no turn.completed line.'),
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
        return [DeliveryMethod::Queue, DeliveryMethod::Typing];
    }

    #[Override]
    public static function signsInWithHeldAccounts(): bool
    {
        return false;
    }

    #[Override]
    public static function resumesSessions(): bool
    {
        return false;
    }

    #[Override]
    public static function modelLine(string $model): string
    {
        return __('core.drivers.codex.terminal.model_line', ['model' => $model]);
    }

    #[Override]
    public static function effortLine(string $effort): string
    {
        return '/model --reasoning='.$effort;
    }

    #[Override]
    public static function compactWindowLine(int $window): Option
    {
        return new None();
    }
}
