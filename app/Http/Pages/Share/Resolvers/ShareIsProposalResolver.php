<?php

declare(strict_types=1);

namespace App\Http\Pages\Share\Resolvers;

use App\Http\Pages\Resolver;
use App\Sharing\Enums\ShareStatus;
use App\Http\Pages\Resolvers\ShareResolver;

/**
 * Whether the share is a proposal still waiting for its approval.
 *
 * @extends Resolver<bool>
 */
final class ShareIsProposalResolver extends Resolver
{
    public function __construct(private readonly ShareResolver $share) {}

    public function resolve(): bool
    {
        return $this->share->resolve()->status === ShareStatus::Proposed;
    }
}
