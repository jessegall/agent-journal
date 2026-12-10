<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Share\Resolvers;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Pages\Resolvers\ShareDataResolver;
use App\Deprecated\Sharing\Data\ShareControlsSectionData;
use App\Deprecated\Sharing\Support\ShareLinkRevealer;
use Illuminate\Container\Attributes\Scoped;

/**
 * What the viewer may do with the share: reveal its link, retry it while it may, revoke it while it runs.
 *
 * @extends PageDataResolver<ShareControlsSectionData>
 */
#[Scoped]
final class ShareControlsDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly ShareDataResolver $share,
        private readonly ShareLinkRevealer $links,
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
