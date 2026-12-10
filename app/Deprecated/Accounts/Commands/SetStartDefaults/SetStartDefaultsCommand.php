<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\SetStartDefaults;

use App\Deprecated\Accounts\AccountCommand;

/**
 * The owner sets the model and effort agents of an account start with, and whether it is its driver's default account.
 *
 * @extends AccountCommand<null>
 *
 * @deprecated
 */
final readonly class SetStartDefaultsCommand extends AccountCommand
{
    public function __construct(
        public string $accountId,
        public string|null $model,
        public string|null $effort,
        public bool $isDefault,
    ) {}
}
