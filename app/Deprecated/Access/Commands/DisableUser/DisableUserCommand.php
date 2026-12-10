<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Commands\DisableUser;

use App\Deprecated\Access\AccessCommand;

/**
 * The owner disables the user account of this address so it is admitted nowhere, and every inbox of the user ends for it.
 *
 * @extends AccessCommand<null>
 *
 * @deprecated
 */
final readonly class DisableUserCommand extends AccessCommand
{
    public function __construct(public string $email) {}
}
