<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Accounts\Concerns\RunsSignIns;
use App\Accounts\Jobs\CleanSignIn;
use App\Accounts\Jobs\WatchSignIn;
use App\Bus\Contracts\AdvisoryLock;
use App\Docker\Contracts\DockerService as Docker;
use App\Drivers\AgentImageService;
use App\Drivers\DriverService;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Files\Contracts\FileService;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Runs sign-ins for the jobs that watch and clean them and for the schedule that queues them; the sign-in handlers run
 * the same steps through RunsSignIns.
 */
final readonly class AccountSignInService
{
    use RunsSignIns;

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
        foreach (SignInAttemptResolver::watchIds()->resolve() as $attemptId) {
            $this->jobs->dispatch(new WatchSignIn($attemptId));
        }

        foreach ($this->cleanupAttemptIds() as $attemptId) {
            $this->jobs->dispatch(new CleanSignIn($attemptId));
        }
    }
}
