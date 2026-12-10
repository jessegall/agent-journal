<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts;

use App\Deprecated\Accounts\Concerns\PreparesSignIns;
use App\Deprecated\Accounts\Jobs\CleanSignIn;
use App\Deprecated\Bus\Contracts\AdvisoryLock;
use App\Engine\Docker\Contracts\DockerService as Docker;
use App\Deprecated\Drivers\AgentImageService;
use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Support\Files\Contracts\FileService;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Bus\Dispatcher;
use App\Deprecated\Accounts\AccountLoginService;
use App\Deprecated\Accounts\AgentUserService;

/**
 * Runs sign-ins for the jobs that watch and clean them and for the schedule that queues them; the sign-in handlers run
 * the same steps through RunsSignIns.
 *
 * @deprecated
 */
final readonly class AccountSignInService
{
    use PreparesSignIns;

    public function __construct(

        private DriverService $drivers,
        private AccountLoginService $logins,
        private AgentImageService $images,
        private Docker $docker,
        private FileService $files,
        private AgentUserService $agentUser,
        private Dispatcher $jobs,
        private AdvisoryLock $lock,
        #[Config('journal.accounts.root')]
        private string $accounts,

    ) {}

    public function queuePending(): void
    {
        foreach ($this->cleanupAttemptIds() as $attemptId) {
            $this->jobs->dispatch(new CleanSignIn($attemptId));
        }
    }
}
