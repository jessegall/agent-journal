<?php

declare(strict_types=1);

namespace App\Sharing\Commands\RequestShare;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\Commands\RequiresRequestKey;
use App\Bus\Attributes\HandledBy;
use App\Sharing\Policies\SharingPolicy;
use App\Sharing\SharingCommand;
use App\Sharing\Support\ShareProposalStatus;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\Contracts\Identifiable;

/**
 * An agent proposes sharing a record it may read: the proposal waits seven days for the owner, holds no token and
 * opens no gateway, and the agent learns only its number and state.
 *
 * @extends SharingCommand<ShareProposalStatus>
 */
#[HandledBy(RequestShareHandler::class)]
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
#[Authorize(SharingPolicy::class, AccessType::RequestShare)]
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
