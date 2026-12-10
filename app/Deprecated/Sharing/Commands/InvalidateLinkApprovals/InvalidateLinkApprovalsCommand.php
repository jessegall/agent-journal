<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\InvalidateLinkApprovals;

use App\Deprecated\Sharing\SharingCommand;

/**
 * The share approvals that rested on a removed link end; only the removal of a link runs it, inside its transaction.
 *
 * @extends SharingCommand<null>
 *
 * @deprecated
 */
final readonly class InvalidateLinkApprovalsCommand extends SharingCommand
{
    public function __construct(public string $linkId) {}
}
