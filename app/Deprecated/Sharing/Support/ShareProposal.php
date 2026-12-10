<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support;

use App\Deprecated\Actors\ActorReference;

/**
 * An agent's proposal to share a root, which the share holds until the owner approves it or it expires: the requester
 * is kept for attribution only, never as authority.
 *
 * @deprecated
 */
final readonly class ShareProposal
{
    public function __construct(public ActorReference $requester) {}
}
