<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\RequestShare;

use App\Deprecated\Bus\Attributes\Commands\RequiresRequestKey;
use App\Deprecated\Models\Support\Contracts\Identifiable;
use App\Deprecated\Sharing\SharingCommand;
use App\Deprecated\Sharing\Support\ShareProposalStatus;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * An agent proposes sharing a record it may read: the proposal waits seven days for the owner, holds no token and
 * opens no gateway, and the agent learns only its number and state.
 *
 * @extends SharingCommand<ShareProposalStatus>
 *
 * @deprecated
 */
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
final readonly class RequestShareCommand extends SharingCommand
{
    public RecordIdentity $root;

    public function __construct(
        Identifiable $root,
        public string $requestKey,
    ) {
        $this->root = RecordIdentity::of($root);
    }
}
