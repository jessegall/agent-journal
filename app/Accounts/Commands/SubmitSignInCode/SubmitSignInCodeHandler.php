<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SubmitSignInCode;

use App\Accounts\AccountSignInService;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class SubmitSignInCodeHandler implements CommandHandler
{
    public function __construct(
        private AccountSignInService $signIns,
        #[Resolver(lock: true)]
        private SignInAttemptResolver $signInAttemptResolver,
    ) {}

    public function handle(SubmitSignInCodeCommand $command): void
    {
        $this->signIns->withinAttempt($command->attemptId, function () use ($command): void {
            $attempt = $this->signInAttemptResolver->oneById($command->attemptId)->resolve();
            $this->signIns->submit($attempt, $command->code);
        });
    }
}
