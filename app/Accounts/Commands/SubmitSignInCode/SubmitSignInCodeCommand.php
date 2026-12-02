<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SubmitSignInCode;

use App\Accounts\Policies\AccountPolicy;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Support\Command;
use SensitiveParameter;

/**
 * The owner gives a waiting sign-in its answer: the pasted secret, or the code the provider's page gave.
 *
 * @extends Command<null>
 */
#[Authorize(AccountPolicy::class, AccessType::Create)]
final readonly class SubmitSignInCodeCommand extends Command
{
    public function __construct(public string $attemptId, #[SensitiveParameter]
        public string $code) {}
}
