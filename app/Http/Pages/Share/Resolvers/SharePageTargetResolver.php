<?php

declare(strict_types=1);

namespace App\Http\Pages\Share\Resolvers;

use App\Http\Layouts\Share\SharePageLayout;
use App\Http\Pages\ChildPages\Data\ChildPageTabData;
use App\Http\Pages\Resolver;
use App\Http\Pages\Resolvers\ShareResolver;
use App\Http\Pages\Share\Data\SharePageTargetData;
use App\Sharing\Enums\ShareStatus;

/**
 * The share the page is about, with the tabs of its page.
 *
 * @extends Resolver<SharePageTargetData>
 */
final class SharePageTargetResolver extends Resolver
{
    public function __construct(private readonly ShareResolver $share) {}

    public function resolve(): SharePageTargetData
    {
        $share = $this->share->resolve();
        $tabs = ChildPageTabData::tabsOf(SharePageLayout::childPages(), ['share' => $share->id], $share->id);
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
