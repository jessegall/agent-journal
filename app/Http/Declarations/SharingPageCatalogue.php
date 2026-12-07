<?php

declare(strict_types=1);

namespace App\Http\Declarations;

use App\Agents\Enums\AccessType;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\DomainClient;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Records\Contracts\TypeProvider;
use App\Records\Enums\ShareRelationType;
use App\Sharing\Data\GatewayConfigureSectionData;
use App\Sharing\Data\GatewayRevisionData;
use App\Sharing\Data\RootShareData;
use App\Sharing\Data\SavedSharePreviewData;
use App\Sharing\Data\ShareAuditData;
use App\Sharing\Data\ShareAuditEntryData;
use App\Sharing\Data\ShareCandidateData;
use App\Sharing\Data\ShareControlsSectionData;
use App\Sharing\Data\ShareFiltersData;
use App\Sharing\Data\ShareLinkData;
use App\Sharing\Data\ShareListItemData;
use App\Sharing\Data\ShareMemberData;
use App\Sharing\Data\SharePreviewData;
use App\Sharing\Data\ShareProposalStatusData;
use App\Sharing\Data\ShareRuntimeData;
use App\Sharing\Enums\GatewayEndpointStatus;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Enums\GatewayOutcome;
use App\Sharing\Enums\ShareAuditActor;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Enums\ShareStatus;
use App\Sharing\Models\Share;

/**
 * The pages Core's Sharing declares, for the owner alone, at /sharing: the list of shares and proposals, one share with
 * its reveal, retry and revoke, the gateway settings with configure, default and disable, and the preview of sharing
 * one record, which confirms, approves or refreshes.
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
                ->visibleWhen(AccessType::EditShares, Share::class)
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
