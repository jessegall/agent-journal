<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\CancelSignIn;

use App\Deprecated\Accounts\AccountLoginService;
use App\Deprecated\Accounts\AgentUserService;
use App\Deprecated\Accounts\Commands\EndSignIn\EndSignInCommand;
use App\Deprecated\Accounts\Commands\PublishSignIn\PublishSignInCommand;
use App\Deprecated\Accounts\Concerns\RunsSignIns;
use App\Deprecated\Accounts\Dtos\SignInStep;
use App\Deprecated\Accounts\Models\SignInAttempt;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\AdvisoryLock;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Engine\Docker\Contracts\DockerService as Docker;
use App\Deprecated\Drivers\AgentImageService;
use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Resolvers\Accounts\SignInAttemptResolver;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use Illuminate\Container\Attributes\Config;
use App\Deprecated\Accounts\Commands\CancelSignIn\CancelSignInCommand;

/**
 * @deprecated
 */
#[Atomic]

final readonly class CancelSignInHandler implements CommandHandler
{
    use RunsSignIns;

    /**
     * @param  SignInAttemptResolver<SignInAttempt>  $attempt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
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

    /**
     * @return Generator<int, EndSignInCommand|PublishSignInCommand, mixed, void>
     */
    public function handle(CancelSignInCommand $command): Generator
    {
        $step = $this->withinAttempt($command->attemptId, fn (): SignInStep => $this->cancelLive($command));
        $child = $step->commandFor($command->attemptId);

        if ($child->isDefined()) {
            yield $child->get();
        }
    }

    private function cancelLive(CancelSignInCommand $command): SignInStep
    {
        $attempt = $this->attempt->byId($command->attemptId)->resolve();

        if ($attempt->isLive()) {
            return $this->cancelSignIn();
        }

        return SignInStep::done();
    }
}
