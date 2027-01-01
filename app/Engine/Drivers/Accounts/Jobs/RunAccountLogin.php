<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\LostDockerConnection;
use App\Engine\Drivers\Accounts\Commands\FinishAccountLogin\FinishAccountLoginCommand;
use App\Engine\Drivers\Accounts\Commands\ShowAccountLoginWait\ShowAccountLoginWaitCommand;
use App\Engine\Drivers\Accounts\Contracts\LoginLauncher;
use App\Engine\Drivers\Accounts\Data\LoginWaitData;
use App\Engine\Drivers\Accounts\Enums\AccountLoginWait;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Drivers\Exceptions\DriverImagePreparing;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Contracts\Queue\Factory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Http\Client\ConnectionException;

/**
 * Starts a provider login's driver, and has it watched until it exits or its time runs out.
 */
final class RunAccountLogin implements BusMessage, ShouldQueue
{
    /**
     * How long the login may wait for the user.
     */
    private const int LOGIN_TIME_LIMIT_SECONDS = 900;

    /**
     * After how many seconds a login that waits looks again.
     */
    private const int SECONDS_BETWEEN_TRIES = 10;

    /**
     * A login runs on the sign-in worker, so it never waits for an image build or holds an ordinary job.
     */
    public string $connection = 'signins';

    /**
     * A login starts once: a second try would start a second driver.
     */
    public int $tries = 1;

    /**
     * A login that must build its agent image first may run longer than the queue worker's own time limit.
     */
    public int $timeout = 1800;

    public function __construct(public readonly string $loginId) {}

    /**
     * Starts the login's driver and queues its first look, or looks again later while Docker or its image is missing.
     */
    public function handle(LoginLauncher $launcher, CommandBus $commands, Factory $queues): void
    {
        $login = AccountLogin::query()->findOrFail($this->loginId);

        if (! $login->status->isLive()) {
            return;
        }

        try {
            $containerId = $this->startOf($login, $launcher, $commands);
        } catch (DriverImagePreparing) {
            $this->waitFor(AccountLoginWait::Image, $login, $commands, $queues);

            return;
        } catch (ConnectionException $failure) {
            if (! LostDockerConnection::is($failure)) {
                throw $failure;
            }

            $this->waitFor(AccountLoginWait::Docker, $login, $commands, $queues);

            return;
        }

        $deadline = now()->addSeconds(self::LOGIN_TIME_LIMIT_SECONDS)->getTimestamp();

        $watch = new WatchAccountLogin($login->id, $containerId, $deadline);

        $queues->connection($watch->connection)->push($watch);
    }

    /**
     * Fails the login with the reason, so its page shows it instead of waiting.
     */
    public function failed(): void
    {
        $this->fail(__('core.engine.drivers.accounts.jobs.run_login.failed'), app(CommandBus::class));
    }

    /**
     * Starts the login's driver, saying first that its image is being prepared when it has to be built.
     */
    private function startOf(AccountLogin $login, LoginLauncher $launcher, CommandBus $commands): string
    {
        if (! $launcher->isPrepared($login->provider)) {
            $this->show($commands, new Some(AccountLoginWait::Image));
        }

        $containerId = $launcher->start($login->id, $login->provider);

        $this->show($commands);

        return $containerId;
    }

    /**
     * Looks again later, or fails the login once it has waited as long as it may.
     */
    private function waitFor(
        AccountLoginWait $wait,
        AccountLogin $login,
        CommandBus $commands,
        Factory $queues,
    ): void {
        $deadline = $login->created_at->addSeconds(self::LOGIN_TIME_LIMIT_SECONDS);

        if (now()->greaterThanOrEqualTo($deadline)) {
            $this->fail($this->reasonFor($wait), $commands);

            return;
        }

        $this->show($commands, new Some($wait));

        $queues->connection($this->connection)->later(self::SECONDS_BETWEEN_TRIES, $this);
    }

    /**
     * Why a login that waited too long failed.
     */
    private function reasonFor(AccountLoginWait $wait): string
    {
        return match ($wait) {
            AccountLoginWait::Docker => __('core.engine.drivers.accounts.jobs.run_login.docker_away'),
            AccountLoginWait::Image => __('core.engine.drivers.accounts.jobs.run_login.preparing_too_long'),
        };
    }

    /**
     * Shows on the login what it waits for.
     *
     * @param  CommandBus  $commands
     * @param  Option<AccountLoginWait>  $wait
     */
    private function show(CommandBus $commands, Option $wait = new None()): void
    {
        $commands->dispatch(new ShowAccountLoginWaitCommand($this->loginId, new LoginWaitData($wait)));
    }

    /**
     * Ends the login without an account, with the reason.
     */
    private function fail(string $reason, CommandBus $commands): void
    {
        $commands->dispatch(new FinishAccountLoginCommand($this->loginId, false, Option::fromValue($reason)));
    }
}
