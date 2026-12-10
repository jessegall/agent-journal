<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Declarations;

use App\Deprecated\Http\Navigation\Contracts\NavigationProvider;
use App\Deprecated\Http\Navigation\Declarations\DomainClient;
use App\Deprecated\Http\Navigation\Declarations\NavigationItem;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Records\Contracts\TypeProvider;
use App\Deprecated\Records\Enums\ShareRelationType;
use App\Deprecated\Sharing\Data\GatewayConfigureSectionData;
use App\Deprecated\Sharing\Data\GatewayRevisionData;
use App\Deprecated\Sharing\Data\RootShareData;
use App\Deprecated\Sharing\Data\SavedSharePreviewData;
use App\Deprecated\Sharing\Data\ShareAuditData;
use App\Deprecated\Sharing\Data\ShareAuditEntryData;
use App\Deprecated\Sharing\Data\ShareCandidateData;
use App\Deprecated\Sharing\Data\ShareControlsSectionData;
use App\Deprecated\Sharing\Data\ShareFiltersData;
use App\Deprecated\Sharing\Data\ShareLinkData;
use App\Deprecated\Sharing\Data\ShareListItemData;
use App\Deprecated\Sharing\Data\ShareMemberData;
use App\Deprecated\Sharing\Data\SharePreviewData;
use App\Deprecated\Sharing\Data\ShareProposalStatusData;
use App\Deprecated\Sharing\Data\ShareRuntimeData;
use App\Deprecated\Sharing\Enums\GatewayEndpointStatus;
use App\Deprecated\Sharing\Enums\GatewayOperationType;
use App\Deprecated\Sharing\Enums\GatewayOutcome;
use App\Deprecated\Sharing\Enums\ShareAuditActor;
use App\Deprecated\Sharing\Enums\ShareAuditType;
use App\Deprecated\Sharing\Enums\ShareStatus;

/**
 * The pages Core's Sharing declares, for the owner alone, at /sharing: the list of shares and proposals, one share with
 * its reveal, retry and revoke, the gateway settings with configure, default and disable, and the preview of sharing
 * one record, which confirms, approves or refreshes.
 *
 * @deprecated
 */
final class SharingPageCatalogue implements NavigationProvider, TypeProvider
{
    /**
     * The shares and their gateways, found in the command palette by the sharing owner.
     */
    public function navigation(): array
    {
        return [
            NavigationItem::link('shares', 'Sharing', 'sharing.shares', Icon::Connections)
                ->offSidebar(),
        ];
    }

    /**
     * The data classes and enums these pages own, generated in the sharing module.
     */
    public function types(): array
    {
        return [
            GatewayConfigureSectionData::class,
            GatewayRevisionData::class,
            RootShareData::class,
            SavedSharePreviewData::class,
            ShareAuditData::class,
            ShareAuditEntryData::class,
            ShareCandidateData::class,
            ShareControlsSectionData::class,
            ShareFiltersData::class,
            ShareLinkData::class,
            ShareMemberData::class,
            SharePreviewData::class,
            ShareProposalStatusData::class,
            ShareListItemData::class,
            ShareRuntimeData::class,
            GatewayEndpointStatus::class,
            GatewayOperationType::class,
            GatewayOutcome::class,
            ShareAuditActor::class,
            ShareAuditType::class,
            ShareRelationType::class,
            ShareStatus::class,
        ];
    }

    /**
     * The sharing pages under their own key, sharing, as checked with the domains' declarations.
     */
    public function declarations(): DomainClient
    {
        return DomainClient::ofCore($this, 'Sharing', 'sharing');
    }
}
