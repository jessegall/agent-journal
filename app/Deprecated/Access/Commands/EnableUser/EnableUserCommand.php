<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Commands\EnableUser;

use App\Deprecated\Access\AccessCommand;

/**
 * The owner enables the user account of this address again, so it may sign in.
 *
 * @extends AccessCommand<null>
 *
 * @deprecated
 */
final readonly class EnableUserCommand extends AccessCommand
{
    public function __construct(public string $email) {}
}
