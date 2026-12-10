<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\SubmitSignInCode;

use App\Deprecated\Accounts\AccountCommand;
use SensitiveParameter;

/**
 * The owner gives a waiting sign-in its answer: the pasted secret, or the code the provider's page gave.
 *
 * @extends AccountCommand<null>
 *
 * @deprecated
 */
final readonly class SubmitSignInCodeCommand extends AccountCommand
{
    public function __construct(public string $attemptId, #[SensitiveParameter]
        public string $code) {}
}
