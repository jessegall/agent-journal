<?php

declare(strict_types=1);

namespace App\CommandRules\Commands\CancelCommandRequest;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Processes\Policies\ProcessPolicy;
use App\Support\Command;

/**
 * The actor who opened a command request, or a user, withdraws it; it stays readable as history.
 *
 * @extends Command<string>
 */
#[Authorize(ProcessPolicy::class, AccessType::Edit)]
final readonly class CancelCommandRequestCommand extends Command
{
    public function __construct(public string $requestId) {}
}
