<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Commands\FinishAccountLogin\FinishAccountLoginCommand;
use App\Engine\Drivers\Accounts\Commands\ShowAccountLoginChallenge\ShowAccountLoginChallengeCommand;
use App\Engine\Drivers\Accounts\Contracts\LoginLauncher;
use App\Engine\Drivers\Accounts\Enums\AccountLoginStatus;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Options\Option;
use App\Engine\Parsing\MatchRemover;
use Illuminate\Contracts\Queue\Queue;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Looks at a running provider login once: shows its challenge once printed, looks again shortly while its program
 * runs, and connects the account or fails the login once it exited or its time ran out.
 */
final class WatchAccountLogin implements BusMessage, ShouldQueue
{
    /**
     * The validate interval seconds.
     */
    private const int VALIDATE_INTERVAL_SECONDS = 2;

    public int $tries = 1;

    public function __construct(
        public readonly string $loginId,
        public readonly string $containerId,
        public readonly int $deadline,
    ) {}

    /**
     * Looks at the login once.
     */
    public function handle(LoginLauncher $launcher, CommandBus $commands, Queue $queue): void
    {
        $login = AccountLogin::query()->findOrFail($this->loginId);

        if ($login->status->isLive()) {
            $this->watch($login, $launcher, $commands, $queue);

            return;
        }

        $launcher->discard($login->id, $this->containerId);
    }

    /**
     * Shows the challenge the program printed, then looks again shortly or finishes the login.
     */
    private function watch(AccountLogin $login, LoginLauncher $launcher, CommandBus $commands, Queue $queue): void
    {
        $output = $launcher->outputOf($this->containerId);

        $this->showChallengeIn($login, $commands, $output);

        if ($this->isCodeRefused($login, $output)) {
            $this->failRefusedCode($login, $launcher, $commands);

            return;
        }

        $isRunning = $launcher->isRunning($this->containerId);

        if ($this->isStillWaiting($isRunning)) {
            $queue->later(self::VALIDATE_INTERVAL_SECONDS, clone $this);

            return;
        }

        $this->finish($login, $launcher, $commands, $output, $isRunning);
    }

    /**
     * Shows the challenge the output holds, once.
     */
    private function showChallengeIn(AccountLogin $login, CommandBus $commands, string $output): void
    {
        if ($login->status->isNot(AccountLoginStatus::Starting)) {
            return;
        }

        foreach ($login->provider->loginChallengeIn($output) as $challenge) {
            $commands->dispatch(new ShowAccountLoginChallengeCommand($login->id, $challenge));
        }
    }

    /**
     * Whether the program refused the code the user gave it.
     */
    private function isCodeRefused(AccountLogin $login, string $output): bool
    {
        return $login->provider->takesLoginCode() && $login->provider->refusesCodeIn($output);
    }

    /**
     * Stops the login's program and fails the login, so its page says the code was not accepted.
     */
    private function failRefusedCode(AccountLogin $login, LoginLauncher $launcher, CommandBus $commands): void
    {
        $launcher->discard($login->id, $this->containerId);

        $failure = __('core.engine.drivers.accounts.jobs.watch_login.code_refused');

        $commands->dispatch(new FinishAccountLoginCommand($login->id, false, Option::fromValue($failure)));
    }

    /**
     * Keeps the login the program wrote and connects the account, or fails the login with the reason.
     */
    private function finish(
        AccountLogin $login,
        LoginLauncher $launcher,
        CommandBus $commands,
        string $output,
        bool $isRunning,
    ): void {
        $nameSource = $launcher->accountNameSourceOf($login->id, $login->provider);
        $written = $launcher->finish($login->id, $login->provider, $this->containerId, $output);
        $failure = Option::fromValue($this->failureOf($output, $isRunning));
        $accountName = $nameSource->flatMap($login->provider->accountNameIn(...));

        $commands->dispatch(new FinishAccountLoginCommand($login->id, $written->isDefined(), $failure, $accountName));
    }

    /**
     * Why a login without an account failed: its time ran out, or the last line its program printed.
     */
    private function failureOf(string $output, bool $isStillRunning): string
    {
        if ($isStillRunning) {
            return __('core.engine.drivers.accounts.jobs.watch_login.timed_out');
        }

        $plain = MatchRemover::remove('/\x1b\[[0-9;?]*[A-Za-z]/', $output);
        $rawLines = preg_split('/\R/', $plain) ?: [];
        $lines = array_values(array_filter(array_map(trim(...), $rawLines)));

        if ($lines === []) {
            return __('core.engine.drivers.accounts.jobs.watch_login.no_login');
        }

        return mb_substr(end($lines), 0, 500);
    }

    /**
     * Whether the login's program still runs within its time, so it is looked at again.
     */
    private function isStillWaiting(bool $isRunning): bool
    {
        return $isRunning && now()->getTimestamp() < $this->deadline;
    }
}
