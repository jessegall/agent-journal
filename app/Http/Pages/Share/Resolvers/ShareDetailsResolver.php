<?php

declare(strict_types=1);

namespace App\Http\Pages\Share\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Pages\Resolvers\ShareResolver;
use App\Http\View\Sharing\ShareDetailsView;
use App\Sharing\Models\ShareMember;
use Illuminate\Container\Attributes\Scoped;

/**
 * The share's details while the page is at its share tab; none at another tab.
 *
 * @extends Resolver<ShareDetailsView>
 */
#[Scoped]
final class ShareDetailsResolver extends Resolver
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
            'members' => ShareMember::findCurrentOf($share),
        ]);
    }
}
