<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SubmitSignInCode;

use App\Accounts\AccountLoginService;
use App\Accounts\AgentUserService;
use App\Accounts\Commands\EndSignIn\EndSignInCommand;
use App\Accounts\Commands\PublishSignIn\PublishSignInCommand;
use App\Accounts\Concerns\RunsSignIns;
use App\Accounts\Dtos\SignInStep;
use App\Accounts\Models\SignInAttempt;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\AdvisoryLock;
use App\Bus\Contracts\CommandHandler;
use App\Engine\Docker\Contracts\DockerService as Docker;
use App\Drivers\AgentImageService;
use App\Drivers\DriverService;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Files\Contracts\FileService;
use App\Support\Resolver\Attributes\Lock;
use Generator;
use Illuminate\Container\Attributes\Config;

/**
 * @deprecated
 */
#[Atomic]

final readonly class SubmitSignInCodeHandler implements CommandHandler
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
    public function handle(SubmitSignInCodeCommand $command): Generator
    {
        $step = $this->withinAttempt($command->attemptId, fn () => $this->submit($command->code, $command->attemptId));
        $child = $step->commandFor($command->attemptId);

        if ($child->isDefined()) {
            yield $child->get();
        }
    }

    private function submit(string $code, string $attemptId): SignInStep
    {
        return $this->submitSignIn($this->attempt->byId($attemptId)->resolve(), $code);
    }
}
