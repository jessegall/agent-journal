<?php

declare(strict_types=1);

namespace App\Sharing\Commands\RequestShare;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\Commands\RequiresRequestKey;
use App\Bus\Command;
use App\Sharing\Policies\ShareRequestPolicy;
use App\Sharing\Support\ShareProposalStatus;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\Contracts\Identifiable;

/**
 * An agent proposes sharing a record it may read: the proposal waits seven days for the owner, holds no token and
 * opens no gateway, and the agent learns only its number and state.
 *
 * @extends Command<ShareProposalStatus>
 */
#[RequiresRequestKey(retentionDays: 31, refusalDays: 365)]
#[Authorize(ShareRequestPolicy::class, AccessType::Create)]
final readonly class RequestShareCommand extends Command
{
    public RecordIdentity $root;

    public function __construct(
        Identifiable $root,
        public string $requestKey,
    ) {
        $this->root = RecordIdentity::of($root);
    }
}
