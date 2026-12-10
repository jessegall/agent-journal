<?php

declare(strict_types=1);

namespace App\Shell\Commands\CancelShellRequest;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Policies\ProcessPolicy;
use App\Shell\ShellCommand;
use App\Support\Data\RecordIdentity;

/**
 * The actor who opened a command request, or a user, withdraws it; it stays readable as history.
 *
 * @extends ShellCommand<RecordIdentity>
 */
#[HandledBy(CancelShellRequestHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::ChangeShellRequest, record: 'requestId')]
final readonly class CancelShellRequestCommand extends ShellCommand
{
    public function __construct(public string $requestId) {}
}
