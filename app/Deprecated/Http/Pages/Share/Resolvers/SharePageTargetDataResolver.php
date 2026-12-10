<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Share\Resolvers;

use App\Deprecated\Http\ChildPages\ChildPageRegistry;
use App\Deprecated\Http\Layouts\Share\SharePageLayout;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Pages\Resolvers\ShareDataResolver;
use App\Deprecated\Http\Pages\Share\Data\SharePageTargetData;
use App\Deprecated\Sharing\Enums\ShareStatus;
use Illuminate\Container\Attributes\Scoped;

/**
 * The share the page is about, with the tabs of its page.
 *
 * @extends PageDataResolver<SharePageTargetData>
 */
#[Scoped]
final class SharePageTargetDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly ChildPageRegistry $children,
        private readonly ShareDataResolver $share,
    ) {}

    protected function resolveValue(): SharePageTargetData
    {
        $share = $this->share->resolve();
        $tabs = $this->children->tabsOf(SharePageLayout::class, ['share' => $share->id], $share->id);
        $isProposal = $share->status === ShareStatus::Proposed;

        return SharePageTargetData::from([
            'id' => $share->id,
            'number' => $share->number,
            'isProposal' => $isProposal,
            'status' => $share->status,
            'recordType' => $share->root_type,
            'tabs' => $tabs,
        ]);
    }
}
