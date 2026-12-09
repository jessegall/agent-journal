<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\BindTaskVerification;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\TaskCommand;

/**
 * Binds a published result receipt to the task check of its process run, once; run by the journal after the receipt
 * committed. A receipt of a process run no check names binds nothing.
 *
 * @extends TaskCommand<null>
 */
#[HandledBy(BindTaskVerificationHandler::class)]
#[Authorize(TaskPolicy::class, AccessType::Edit)]
final readonly class BindTaskVerificationCommand extends TaskCommand
{
    public function __construct(public string $runId, public string $receiptId) {}
}
