<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SubmitSignInCode;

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

final readonly class SubmitSignInCodeHandler implements CommandHandler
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

    public function handle(SubmitSignInCodeCommand $command): void
    {
        $this->withinAttempt($command->attemptId, fn () => $this->submit($command->code));
    }

    private function submit(string $code): void
    {
        $this->submitSignIn($this->attempt->resolve(), $code);
    }
}
