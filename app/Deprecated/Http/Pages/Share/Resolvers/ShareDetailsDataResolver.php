<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Share\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Pages\Resolvers\ShareDataResolver;
use App\Deprecated\Http\View\Sharing\ShareDetailsView;
use App\Deprecated\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Deprecated\Sharing\Models\Share;
use Illuminate\Container\Attributes\Scoped;

/**
 * The share's details while the page is at its share tab; none at another tab.
 *
 * @extends PageDataResolver<ShareDetailsView>
 */
#[Scoped]
final class ShareDetailsDataResolver extends PageDataResolver
{
    public function __construct(private readonly ShareDataResolver $share) {}

    protected function resolveValue(): ShareDetailsView
    {
        $share = $this->share->resolve();

        return ShareDetailsView::from([
            'state' => $share->status->value,
            'recordType' => $share->root_type,
            'gateway' => self::gatewayKeyOf($share),
            'expires' => $share->expires_at,
            'members' => array_values($share->approvedMembers()->all()),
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

        return ShareGatewayConfigurationResolver::one($share->share_gateway_configuration_id)->resolve()->gateway_key;
    }
}
