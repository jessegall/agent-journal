<?php

declare(strict_types=1);

namespace App\Http\Pages\Share\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Pages\Resolvers\ShareResolver;
use App\Http\Requests\Sharing\ShareRequest;
use App\Http\View\Sharing\ShareDetailsView;
use App\Sharing\Models\ShareMember;
use Spatie\LaravelData\Optional;

/**
 * The share's details while the page is at its share tab; none at another tab.
 *
 * @extends Resolver<ShareDetailsView|Optional>
 */
final class ShareDetailsResolver extends Resolver
{
    public function __construct(private readonly ShareResolver $share, private readonly ShareRequest $request) {}

    public function resolve(): ShareDetailsView|Optional
    {
        if ($this->request->chosenTab('share') !== 'share') {
            return Optional::create();
        }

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
