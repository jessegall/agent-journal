<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SubmitSignInCode;

use App\Accounts\AccountCommand;
use App\Accounts\Policies\AccountPolicy;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use SensitiveParameter;

/**
 * The owner gives a waiting sign-in its answer: the pasted secret, or the code the provider's page gave.
 *
 * @extends AccountCommand<null>
 */
#[HandledBy(SubmitSignInCodeHandler::class)]
#[Authorize(AccountPolicy::class, AccessType::Create)]
final readonly class SubmitSignInCodeCommand extends AccountCommand
{
    public function __construct(public string $attemptId, #[SensitiveParameter]
        public string $code) {}
}
