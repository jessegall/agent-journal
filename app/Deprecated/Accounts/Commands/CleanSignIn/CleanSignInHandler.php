<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\CleanSignIn;

use App\Deprecated\Accounts\AccountLoginService;
use App\Deprecated\Accounts\AgentUserService;
use App\Deprecated\Accounts\Concerns\RunsSignIns;
use App\Deprecated\Bus\Contracts\AdvisoryLock;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Engine\Docker\Contracts\DockerService as Docker;
use App\Deprecated\Drivers\AgentImageService;
use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Support\Files\Contracts\FileService;
use Illuminate\Container\Attributes\Config;
use App\Deprecated\Accounts\Commands\CleanSignIn\CleanSignInCommand;

/**
 * Cleans up a sign-in that ended, under the lock of its attempt.
 *
 * @deprecated
 */
final readonly class CleanSignInHandler implements CommandHandler
{
    use RunsSignIns;

    public function __construct(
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
