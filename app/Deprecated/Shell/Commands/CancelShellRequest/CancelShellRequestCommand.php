<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\CancelShellRequest;

use App\Deprecated\Shell\ShellCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * The actor who opened a command request, or a user, withdraws it; it stays readable as history.
 *
 * @extends ShellCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class CancelShellRequestCommand extends ShellCommand
{
    public function __construct(public string $requestId) {}
}
