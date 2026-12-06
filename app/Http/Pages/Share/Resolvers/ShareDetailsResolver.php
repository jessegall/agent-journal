<?php

declare(strict_types=1);

namespace App\Http\Pages\Share\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Pages\Resolvers\ShareResolver;
use App\Http\View\Sharing\ShareDetailsView;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Resolvers\Sharing\ShareMemberResolver;
use App\Sharing\Models\Share;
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
            'gateway' => self::gatewayKeyOf($share),
            'expires' => $share->expires_at,
            'members' => array_values(ShareMemberResolver::currentFor($share)->many()->resolve()->all()),
        ]);
    }

    /**
     * The key of the gateway the share is served under; none for a proposal, which has no gateway yet.
     */
    private static function gatewayKeyOf(Share $share): string|null
    {
        if ($share->share_gateway_configuration_id === null) {
            return null;
        }

        return ShareGatewayConfigurationResolver::gatewayKeyFor($share->share_gateway_configuration_id)->resolve();
    }
}
