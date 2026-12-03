<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\DomainClient;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Records\Contracts\TypeProvider;
use App\Records\Enums\ShareRelationType;
use App\Sharing\Data\GatewayConfigurePartData;
use App\Sharing\Data\ShareAuditData;
use App\Sharing\Data\ShareAuditEntryData;
use App\Sharing\Data\ShareCandidateData;
use App\Sharing\Data\ShareControlsPartData;
use App\Sharing\Data\ShareFiltersData;
use App\Sharing\Data\ShareLinkData;
use App\Sharing\Data\SharePreviewData;
use App\Sharing\Data\ShareProposalStatusData;
use App\Sharing\Enums\GatewayEndpointStatus;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Enums\GatewayOutcome;
use App\Sharing\Enums\ShareAuditActor;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Enums\ShareStatus;
use App\Sharing\Resources\GatewayRevisionData;
use App\Sharing\Resources\RootShareData;
use App\Sharing\Resources\SavedSharePreviewData;
use App\Sharing\Resources\ShareMemberData;
use App\Sharing\Resources\ShareRowData;
use App\Sharing\Resources\ShareRuntimeData;
use App\Sharing\Support\SharingOwnerCheck;

/**
 * The pages Core's Sharing declares, for the owner alone, at /sharing: the list of shares and proposals, one share with
 * its reveal, retry and revoke, the gateway settings with configure, default and disable, and the preview of sharing
 * one record, which confirms, approves or refreshes.
 */
final class SharingPages implements NavigationProvider, TypeProvider
{
    /**
     * The shares and their gateways, found in the command palette by the sharing owner.
     */
    public function navigation(): array
    {
        return [
            NavigationItem::link('shares', 'Sharing', 'sharing.shares', Icon::Connections)
                ->visibleWhen(SharingOwnerCheck::class)
                ->offSidebar(),
        ];
    }

    /**
     * The data classes and enums these pages own, generated in the sharing module.
     */
    public function types(): array
    {
        return [
            GatewayConfigurePartData::class,
            GatewayRevisionData::class,
            RootShareData::class,
            SavedSharePreviewData::class,
            ShareAuditData::class,
            ShareAuditEntryData::class,
            ShareCandidateData::class,
            ShareControlsPartData::class,
            ShareFiltersData::class,
            ShareLinkData::class,
            ShareMemberData::class,
            SharePreviewData::class,
            ShareProposalStatusData::class,
            ShareRowData::class,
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
