<?php

declare(strict_types=1);

namespace App\Accounts\Commands\CleanSignIn;

use App\Accounts\AccountLoginService;
use App\Accounts\AgentUserService;
use App\Accounts\Concerns\RunsSignIns;
use App\Bus\Contracts\AdvisoryLock;
use App\Bus\Contracts\CommandHandler;
use App\Docker\Contracts\DockerService as Docker;
use App\Drivers\AgentImageService;
use App\Drivers\DriverService;
use App\Support\Files\Contracts\FileService;
use Illuminate\Container\Attributes\Config;

/**
 * Cleans up a sign-in that ended, under the lock of its attempt.
 */
final readonly class CleanSignInHandler implements CommandHandler
{
    use RunsSignIns;

    public function __construct(

        // ----------[ Dependencies ]----------

        private DriverService $drivers,
        private AccountLoginService $logins,
        private AgentImageService $images,
        private Docker $docker,
        private FileService $files,
        private AgentUserService $agentUser,
        private AdvisoryLock $lock,
        #[Config('journal.accounts.root')]
        private string $accounts,

    ) {}

    public function handle(CleanSignInCommand $command): void
    {
        $this->cleanup($command->attemptId);
    }
}
