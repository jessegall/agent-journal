<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Commands\FinishAccountLogin\FinishAccountLoginCommand;
use App\Engine\Drivers\Accounts\Contracts\LoginLauncher;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Options\Option;
use App\Engine\Sessions\Jobs\Middleware\ReturnWhileImageIsBuilt;
use Illuminate\Contracts\Queue\Queue;
use Illuminate\Contracts\Queue\ShouldQueue;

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
     * Another worker may build the same image at this moment.
     *
     * @return list<class-string>
     */
    public function middleware(): array
    {
        return [ReturnWhileImageIsBuilt::class];
    }

    /**
     * Starts the login's driver and queues its first look.
     */
    public function handle(LoginLauncher $launcher, Queue $queue): void
    {
        $login = AccountLogin::query()->findOrFail($this->loginId);
        $containerId = $launcher->start($login->id, $login->provider);
        $deadline = now()->addSeconds(self::LOGIN_TIME_LIMIT_SECONDS)->getTimestamp();

        $queue->push(new WatchAccountLogin($login->id, $containerId, $deadline));
    }

    /**
     * Fails the login with the reason, so its page shows it instead of waiting.
     */
    public function failed(): void
    {
        $failure = __('core.engine.drivers.accounts.jobs.run_login.failed');

        app(CommandBus::class)->dispatch(
            new FinishAccountLoginCommand($this->loginId, false, Option::fromValue($failure)),
        );
    }
}
