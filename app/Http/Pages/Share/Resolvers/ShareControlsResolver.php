<?php

declare(strict_types=1);

namespace App\Http\Pages\Share\Resolvers;

use App\Actors\Contracts\CurrentActor;
use App\Http\Pages\Resolver;
use App\Http\Pages\Resolvers\ShareResolver;
use App\Sharing\Data\ShareControlsSectionData;
use App\Sharing\Support\ShareLinkReader;
use Illuminate\Container\Attributes\Scoped;

/**
 * What the viewer may do with the share: reveal its link, retry it while it may, revoke it while it runs.
 *
 * @extends Resolver<ShareControlsSectionData>
 */
#[Scoped]
final class ShareControlsResolver extends Resolver
{
    public function __construct(
        private readonly ShareResolver $share,
        private readonly ShareLinkReader $links,
        private readonly CurrentActor $actors,
    ) {}

    protected function resolveValue(): ShareControlsSectionData
    {
        $share = $this->share->resolve();

        return ShareControlsSectionData::from([
            'id' => $share->id,
            'status' => $share->status,
            'canReveal' => $this->links->linkFor($this->actors->actor(), $share->id)->isDefined(),
            'canRetry' => $share->status->canRetry() && $share->expires_at->isFuture(),
            'canRevoke' => ! $share->status->isTerminal(),
        ]);
    }
}
