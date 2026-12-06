<?php

declare(strict_types=1);

namespace App\Http\Pages\Share\Resolvers;

use App\Http\ChildPages\ChildPageRegistry;
use App\Http\Layouts\Share\SharePageLayout;
use App\Http\Pages\PageDataResolver;
use App\Http\Pages\Resolvers\ShareResolver;
use App\Http\Pages\Share\Data\SharePageTargetData;
use App\Sharing\Enums\ShareStatus;
use Illuminate\Container\Attributes\Scoped;

/**
 * The share the page is about, with the tabs of its page.
 *
 * @extends PageDataResolver<SharePageTargetData>
 */
#[Scoped]
final class SharePageTargetResolver extends PageDataResolver
{
    public function __construct(
        private readonly ChildPageRegistry $children,
        private readonly ShareResolver $share,
    ) {}

    protected function resolveValue(): SharePageTargetData
    {
        $share = $this->share->resolve();
        $tabs = $this->children->tabsOf(SharePageLayout::class, ['share' => $share->id], $share->id);
        $isProposal = $share->status === ShareStatus::Proposed;

        return new SharePageTargetData(
            $share->id,
            $share->number,
            $isProposal,
            $share->status,
            $share->root_type,
            $tabs,
        );
    }
}
