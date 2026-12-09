<?php

declare(strict_types=1);

namespace App\Sharing\Commands\InvalidateLinkApprovals;

use App\Bus\Attributes\HandledBy;
use App\Sharing\SharingCommand;

/**
 * The share approvals that rested on a removed link end; only the removal of a link runs it, inside its transaction.
 *
 * @extends SharingCommand<null>
 */
#[HandledBy(InvalidateLinkApprovalsHandler::class)]
final readonly class InvalidateLinkApprovalsCommand extends SharingCommand
{
    public function __construct(public string $linkId) {}
}
