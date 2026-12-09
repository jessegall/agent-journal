<?php

declare(strict_types=1);

namespace App\Accounts\Commands\CancelSignIn;

use App\Accounts\AccountLoginService;
use App\Accounts\AgentUserService;
use App\Accounts\Concerns\RunsSignIns;
use App\Accounts\Models\SignInAttempt;
use App\Bus\Contracts\AdvisoryLock;
use App\Bus\Contracts\CommandHandler;
use App\Docker\Contracts\DockerService as Docker;
use App\Drivers\AgentImageService;
use App\Drivers\DriverService;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Files\Contracts\FileService;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Illuminate\Container\Attributes\Config;

final readonly class CancelSignInHandler implements CommandHandler
{
    use RunsSignIns;

    /**
     * @param  SignInAttemptResolver<SignInAttempt>  $attempt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private SignInAttemptResolver $attempt,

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

    public function handle(CancelSignInCommand $command): void
    {
        $this->withinAttempt($command->attemptId, $this->cancelLive(...));
    }

    private function cancelLive(): void
    {
        $attempt = $this->attempt->resolve();

        if ($attempt->isLive()) {
            $this->cancelSignIn($attempt);
        }
    }
}
