<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SubmitSignInCode;

use App\Accounts\AccountSignInService;
use App\Accounts\Models\SignInAttempt;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

final readonly class SubmitSignInCodeHandler implements CommandHandler
{
    /**
     * @param  SignInAttemptResolver<SignInAttempt>  $attempt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private SignInAttemptResolver $attempt,

        // ----------[ Dependencies ]----------

        private AccountSignInService $signIns,

    ) {}

    public function handle(SubmitSignInCodeCommand $command): void
    {
        $this->signIns->withinAttempt($command->attemptId, fn () => $this->submit($command->code));
    }

    private function submit(string $code): void
    {
        $this->signIns->submit($this->attempt->resolve(), $code);
    }
}
