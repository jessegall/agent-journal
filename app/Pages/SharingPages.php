<?php

declare(strict_types=1);

namespace App\Pages;

use App\Agents\Drivers\Contracts\NativePartProvider;
use App\Declarations\Page;
use App\Declarations\PageActions;
use App\Http\Components\Component\Component;
use App\Http\Controllers\Sharing\ApproveShareRequestController;
use App\Http\Controllers\Sharing\ConfigureShareGatewayController;
use App\Http\Controllers\Sharing\CreateShareController;
use App\Http\Controllers\Sharing\DisableShareGatewayController;
use App\Http\Controllers\Sharing\MakeShareGatewayDefaultController;
use App\Http\Controllers\Sharing\RefreshShareScopeController;
use App\Http\Controllers\Sharing\RetryShareController;
use App\Http\Controllers\Sharing\RevealShareLinkController;
use App\Http\Controllers\Sharing\RevokeShareController;
use App\Http\Controllers\Sharing\SharePreviewController;
use App\Http\Pages\Sharing\Gateways as GatewaySettingsPageData;
use App\Http\Pages\Sharing\GatewaysBuilder as GatewaySettingsPageBuilder;
use App\Http\Pages\Sharing\Index as ShareListPageData;
use App\Http\Pages\Sharing\IndexBuilder as ShareListPageBuilder;
use App\Http\Pages\Sharing\Partials\Audit;
use App\Http\Pages\Sharing\Partials\Body;
use App\Http\Pages\Sharing\Partials\Controls;
use App\Http\Pages\Sharing\Partials\Details;
use App\Http\Pages\Sharing\Partials\GatewayConfigureForm;
use App\Http\Pages\Sharing\Partials\Runtime;
use App\Http\Pages\Sharing\Partials\SharePreviewPart;
use App\Http\Pages\Sharing\Preview as SharePreviewPageData;
use App\Http\Pages\Sharing\PreviewBuilder as SharePreviewPageBuilder;
use App\Http\Pages\Sharing\Resolvers\ShareBodySlotReader;
use App\Http\Pages\Sharing\Show;
use App\Http\Pages\Sharing\ShowBuilder;
use App\Navigation\Contracts\PageProvider;
use App\Navigation\Declarations\DomainClient;
use App\Navigation\Enums\Icon;
use App\Records\Contracts\TypeProvider;
use App\Records\Enums\ShareRelationType;
use App\Sharing\Data\GatewayConfigurePartData;
use App\Sharing\Data\GatewayRevisionData;
use App\Sharing\Data\RootShareData;
use App\Sharing\Data\SavedSharePreviewData;
use App\Sharing\Data\ShareAuditData;
use App\Sharing\Data\ShareAuditEntryData;
use App\Sharing\Data\ShareCandidateData;
use App\Sharing\Data\ShareControlsPartData;
use App\Sharing\Data\ShareFiltersData;
use App\Sharing\Data\ShareLinkData;
use App\Sharing\Data\ShareMemberData;
use App\Sharing\Data\SharePreviewData;
use App\Sharing\Data\ShareProposalStatusData;
use App\Sharing\Data\ShareRowData;
use App\Sharing\Data\ShareRuntimeData;
use App\Sharing\Enums\GatewayEndpointStatus;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Enums\GatewayOutcome;
use App\Sharing\Enums\ShareAuditActor;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Enums\ShareStatus;
use App\Sharing\Support\SharingOwnerCheck;
use App\Web\Declarations\ComponentSlot;

/**
 * The pages Core's Sharing declares, for the owner alone, at /sharing: the list of shares and proposals, one share with
 * its reveal, retry and revoke, the gateway settings with configure, default and disable, and the preview of sharing
 * one record, which confirms, approves or refreshes.
 */
final class SharingPages implements NativePartProvider, PageProvider, TypeProvider
{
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
            Audit::class,
            Controls::class,
            Details::class,
            Runtime::class,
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
     * The native parts the share layouts mount: a share's direct controls, its gateway's runtime and its audit, the
     * form that configures a gateway, and the share preview's choices and confirmations.
     *
     * @return list<class-string<Component>>
     */
    public function nativeParts(): array
    {
        return [
            GatewayConfigureForm::class,
            SharePreviewPart::class,
        ];
    }

    public function pages(): array
    {
        return [
            Page::build()
                ->key('shares')
                ->title('Shares')
                ->icon(Icon::Docs)
                ->pageType(ShareListPageData::class)
                ->pageBuilder(ShareListPageBuilder::class)
                ->declaredLayout()
                ->finish()
                ->visibleWhen(SharingOwnerCheck::class),
            Page::build()
                ->key('share')
                ->title('Share')
                ->icon(Icon::Docs)
                ->pageType(Show::class)
                ->pageBuilder(ShowBuilder::class)
                ->declaredLayout()
                ->finish()
                ->at('shares/{share}')
                ->withWindowFields('tab', 'auditAfter')
                ->withComponentSlots(new ComponentSlot('body', 'share_body', Body::class, ShareBodySlotReader::class))
                ->visibleWhen(SharingOwnerCheck::class)
                ->actions(fn (PageActions $actions) => $actions
                    ->post('shares/{share}/link', RevealShareLinkController::class, 'reveal-share-link')
                    ->post('shares/{share}/retry', RetryShareController::class, 'retry-share')
                    ->delete('shares/{share}', RevokeShareController::class, 'revoke-share')),
            Page::build()
                ->key('gateways')
                ->title('Share gateways')
                ->icon(Icon::Docs)
                ->pageType(GatewaySettingsPageData::class)
                ->pageBuilder(GatewaySettingsPageBuilder::class)
                ->declaredLayout()
                ->finish()
                ->at('gateways')
                ->visibleWhen(SharingOwnerCheck::class)
                ->actions(fn (PageActions $actions) => $actions
                    ->post('gateways', ConfigureShareGatewayController::class, 'configure-share-gateway')
                    ->post(
                        'gateways/{configuration}/default',
                        MakeShareGatewayDefaultController::class,
                        'make-share-gateway-default',
                    )
                    ->delete(
                        'gateways/{configuration}',
                        DisableShareGatewayController::class,
                        'disable-share-gateway',
                    )),
            Page::build()
                ->key('share-preview')
                ->title('Share')
                ->icon(Icon::Docs)
                ->pageType(SharePreviewPageData::class)
                ->pageBuilder(SharePreviewPageBuilder::class)
                ->declaredLayout()
                ->finish()
                ->at('{reference}')
                ->visibleWhen(SharingOwnerCheck::class)
                ->actions(fn (PageActions $actions) => $actions
                    ->post('{reference}/previews', SharePreviewController::class, 'save-share-preview')
                    ->post('{reference}/shares', CreateShareController::class, 'create-share')
                    ->post(
                        'shares/{share}/approval',
                        ApproveShareRequestController::class,
                        'approve-share-request',
                    )
                    ->post(
                        'shares/{share}/scope',
                        RefreshShareScopeController::class,
                        'refresh-share-scope',
                    )),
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
