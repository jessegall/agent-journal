<?php

declare(strict_types=1);

namespace App\Http\Pages\Share\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Pages\Resolvers\ShareResolver;
use App\Http\View\Sharing\ShareDetailsView;
use App\Resolvers\Sharing\ShareMemberResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The share's details while the page is at its share tab; none at another tab.
 *
 * @extends PageDataResolver<ShareDetailsView>
 */
#[Scoped]
final class ShareDetailsResolver extends PageDataResolver
{
    public function __construct(private readonly ShareResolver $share) {}

    protected function resolveValue(): ShareDetailsView
    {
        $share = $this->share->resolve();

        return ShareDetailsView::from([
            'state' => $share->status->value,
            'recordType' => $share->root_type,
            'gateway' => $share->gatewayKey(),
            'expires' => $share->expires_at,
            'members' => array_values(ShareMemberResolver::currentOf($share)->many()->resolve()->all()),
        ]);
    }
}
