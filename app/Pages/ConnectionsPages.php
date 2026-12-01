<?php

declare(strict_types=1);

namespace App\Pages;

use App\Connections\ConnectionsOwnerCheck;
use App\Connections\Data\BindingListData;
use App\Connections\Data\BindingProviderData;
use App\Connections\Data\ConnectProjectWindowData;
use App\Connections\Data\EnvironmentOptionData;
use App\Connections\Data\FileCommentData;
use App\Connections\Data\FileThreadData;
use App\Connections\Data\InstallAttemptListData;
use App\Connections\Data\InstallAttemptRowData;
use App\Connections\Data\IntegrationServiceData;
use App\Connections\Data\JoinTargetData;
use App\Connections\Data\ProjectBindingRowData;
use App\Connections\Data\ProjectTreeEntryData;
use App\Connections\Data\ReleaseOfferData;
use App\Connections\Data\ReleaseTargetData;
use App\Connections\Data\SupportRecordRowData;
use App\Connections\Data\TerminalSignInRowData;
use App\Connections\Enums\BindingReadiness;
use App\Connections\Enums\CommandRunStatus;
use App\Connections\Enums\ConnectionAuditActor;
use App\Connections\Enums\ConnectionAuditType;
use App\Connections\IntegrationsEnabledCheck;
use App\Navigation\Contracts\NavigationProvider;
use App\Navigation\Declarations\DomainClient;
use App\Navigation\Declarations\NavigationItem;
use App\Navigation\Enums\Icon;
use App\Projects\Enums\DeviceGrantStatus;
use App\Projects\Enums\InstallAttemptStatus;
use App\Projects\Enums\InvitationMode;
use App\Records\Contracts\TypeProvider;

/**
 * The pages Core's Connections declares, for the owner alone, under /connections: the Connected projects window.
 */
final class ConnectionsPages implements NavigationProvider, TypeProvider
{
    /**
     * Link a project is found in the command palette and on the Projects page; the sidebar draws only the design's
     * pages.
     */
    public function navigation(): array
    {
        return [
            NavigationItem::link(
                'connect',
                'Link a project',
                'connections.projects.link',
                Icon::Connections,
                position: 50,
            )
                ->visibleWhen(ConnectionsOwnerCheck::class)
                ->offSidebar(),
            NavigationItem::link('projects', 'Projects', 'connections.projects', Icon::Project, position: 55)
                ->visibleWhen(ConnectionsOwnerCheck::class),
            // Home v6 step 36: just above Accounts, and only while integrations are switched on, as its page is.
            NavigationItem::link(
                'integrations',
                'Integrations',
                'connections.integrations',
                Icon::Connections,
                position: 56,
            )
                ->visibleWhen(IntegrationsEnabledCheck::class),
        ];
    }

    /**
     * The data classes and enums these pages own, generated in the connections module.
     */
    public function types(): array
    {
        return [
            IntegrationServiceData::class,
            BindingListData::class,
            BindingProviderData::class,
            ConnectProjectWindowData::class,
            EnvironmentOptionData::class,
            FileCommentData::class,
            FileThreadData::class,
            InstallAttemptListData::class,
            InstallAttemptRowData::class,
            JoinTargetData::class,
            ProjectBindingRowData::class,
            ProjectTreeEntryData::class,
            ReleaseOfferData::class,
            ReleaseTargetData::class,
            SupportRecordRowData::class,
            TerminalSignInRowData::class,
            BindingReadiness::class,
            CommandRunStatus::class,
            ConnectionAuditActor::class,
            ConnectionAuditType::class,
            DeviceGrantStatus::class,
            InstallAttemptStatus::class,
            InvitationMode::class,
        ];
    }

    /**
     * The Connections pages under their own key, connections, as checked with the domains' declarations.
     */
    public function declarations(): DomainClient
    {
        return DomainClient::ofCore($this, 'Connections', 'connections');
    }
}
