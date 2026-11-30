<?php

declare(strict_types=1);

namespace App\Pages;

use App\Agents\Drivers\Contracts\NativePartProvider;
use App\Connections\ConnectionsOwnerCheck;
use App\Connections\Data\BindingListData;
use App\Connections\Data\BindingProviderData;
use App\Connections\Data\ConnectProjectWindowData;
use App\Connections\Data\EnvironmentOptionData;
use App\Connections\Data\FileCommentData;
use App\Connections\Data\FilePaneData;
use App\Connections\Data\FileThreadData;
use App\Connections\Data\FileWindowData;
use App\Connections\Data\InstallAttemptListData;
use App\Connections\Data\InstallAttemptRowData;
use App\Connections\Data\IntegrationConnectPartData;
use App\Connections\Data\IntegrationServiceData;
use App\Connections\Data\JoinTargetData;
use App\Connections\Data\ProjectBindingRowData;
use App\Connections\Data\ProjectPaneData;
use App\Connections\Data\ProjectTreeEntryData;
use App\Connections\Data\ProjectWindowData;
use App\Connections\Data\ReleaseOfferData;
use App\Connections\Data\ReleaseTargetData;
use App\Connections\Data\SupportRecordRowData;
use App\Connections\Data\TerminalSignInRowData;
use App\Connections\Enums\BindingReadiness;
use App\Connections\Enums\CommandRunStatus;
use App\Connections\Enums\ConnectionAuditActor;
use App\Connections\Enums\ConnectionAuditType;
use App\Connections\Enums\FileWindowStatus;
use App\Connections\IntegrationsEnabledCheck;
use App\Declarations\Page;
use App\Http\Components\Component\Component;
use App\Http\Pages\Connections\Device as DeviceApprovalPageData;
use App\Http\Pages\Connections\DeviceBuilder as DeviceApprovalPageBuilder;
use App\Http\Pages\Connections\File as FilePageData;
use App\Http\Pages\Connections\FileBuilder as FilePageBuilder;
use App\Http\Pages\Connections\Index as ConnectedProjectsPageData;
use App\Http\Pages\Connections\IndexBuilder as ConnectProjectPageBuilder;
use App\Http\Pages\Connections\Partials\ConnectedProjectsPart;
use App\Http\Pages\Connections\Partials\FileLinesPart;
use App\Http\Pages\Connections\Partials\ProjectTreePart;
use App\Http\Pages\Connections\Project as ProjectPageData;
use App\Http\Pages\Connections\ProjectBuilder as ProjectPageBuilder;
use App\Http\Pages\Integrations\Index as IntegrationsPageData;
use App\Http\Pages\Integrations\IndexBuilder as IntegrationPageBuilder;
use App\Http\Pages\Integrations\Partials\IntegrationConnectPart;
use App\Http\Pages\Projects\Index as ProjectsPageData;
use App\Http\Pages\Projects\IndexBuilder as ProjectsPageBuilder;
use App\Http\Windows\FileWindow;
use App\Http\Windows\FileWindowBuilder;
use App\Http\Windows\ProjectWindow;
use App\Http\Windows\ProjectWindowBuilder;
use App\Navigation\Contracts\NavigationProvider;
use App\Navigation\Contracts\PageProvider;
use App\Navigation\Declarations\DomainClient;
use App\Navigation\Declarations\NavigationItem;
use App\Navigation\Enums\Icon;
use App\Projects\Enums\DeviceGrantStatus;
use App\Projects\Enums\InstallAttemptStatus;
use App\Projects\Enums\InvitationMode;
use App\Projects\Enums\ProjectWindowStatus;
use App\Records\Contracts\TypeProvider;
use App\Web\Enums\WindowPlace;

/**
 * The pages Core's Connections declares, for the owner alone, under /connections: the Connected projects window.
 */
final class ConnectionsPages implements NativePartProvider, NavigationProvider, PageProvider, TypeProvider
{
    /**
     * The Connected projects part its page and Settings draw, the Integrations reader's Connect, the project's file
     * tree and a file's lines.
     *
     * @return list<class-string<Component>>
     */
    public function nativeParts(): array
    {
        return [
            ConnectedProjectsPart::class,
            FileLinesPart::class,
            IntegrationConnectPart::class,
            ProjectTreePart::class,
        ];
    }

    public function pages(): array
    {
        return [
            Page::build()
                ->key('connect')
                ->title('Connected projects')
                ->icon(Icon::Connections)
                ->pageType(ConnectedProjectsPageData::class)
                ->pageBuilder(ConnectProjectPageBuilder::class)
                ->declaredLayout()
                ->finish()
                ->visibleWhen(ConnectionsOwnerCheck::class),
            Page::build()
                ->key('device')
                ->title('Approve a terminal')
                ->icon(Icon::Connections)
                ->pageType(DeviceApprovalPageData::class)
                ->pageBuilder(DeviceApprovalPageBuilder::class)
                ->declaredLayout()
                ->finish()
                ->at('devices/{code}')
                ->visibleWhen(ConnectionsOwnerCheck::class),
            Page::build()
                ->key('projects')
                ->title('Projects')
                ->icon(Icon::Project)
                ->pageType(ProjectsPageData::class)
                ->pageBuilder(ProjectsPageBuilder::class)
                ->declaredLayout()
                ->finish()
                ->at('projects')
                ->visibleWhen(ConnectionsOwnerCheck::class),
            // Shown only once integrations are switched on.
            Page::build()
                ->key('integrations')
                ->title('Integrations')
                ->icon(Icon::Connections)
                ->pageType(IntegrationsPageData::class)
                ->pageBuilder(IntegrationPageBuilder::class)
                ->declaredLayout()
                ->finish()
                ->at('integrations')
                ->visibleWhen(IntegrationsEnabledCheck::class),
            Page::build()
                ->key('project')
                ->title('Project')
                ->icon(Icon::Project)
                ->pageType(ProjectPageData::class)
                ->pageBuilder(ProjectPageBuilder::class)
                ->declaredLayout()
                ->withWindow(ProjectWindow::class, ProjectWindowBuilder::class, 'ProjectPane.vue')
                ->finish()
                ->at('project')
                ->onHome(60)
                ->placedAs(WindowPlace::Tree)
                ->withWindowFields('open')
                ->visibleWhen(ConnectionsOwnerCheck::class),
            Page::build()
                ->key('file')
                ->title('File')
                ->icon(Icon::File)
                ->pageType(FilePageData::class)
                ->pageBuilder(FilePageBuilder::class)
                ->declaredLayout()
                ->withWindow(FileWindow::class, FileWindowBuilder::class, 'FilePane.vue')
                ->finish()
                ->at('file')
                ->onHome(61)
                ->placedAs(WindowPlace::Editor)
                ->withWindowFields('path')
                ->visibleWhen(ConnectionsOwnerCheck::class),
        ];
    }

    /**
     * Link a local project is found in the command palette and in Settings; the sidebar draws only the design's pages.
     */
    public function navigation(): array
    {
        return [
            NavigationItem::page('connect', 'Link a local project', Icon::Connections, position: 50)->offSidebar(),
            NavigationItem::page('projects', 'Projects', Icon::Project, position: 55),
            // Home v6 step 36: just above Accounts, and only while integrations are switched on, as its page is.
            NavigationItem::page('integrations', 'Integrations', Icon::Connections, position: 56),
        ];
    }

    /**
     * The data classes and enums these pages own, generated in the connections module.
     */
    public function types(): array
    {
        return [
            FilePaneData::class,
            ProjectPaneData::class,
            IntegrationConnectPartData::class,
            IntegrationServiceData::class,
            BindingListData::class,
            BindingProviderData::class,
            ConnectProjectWindowData::class,
            EnvironmentOptionData::class,
            FileCommentData::class,
            FileThreadData::class,
            FileWindowData::class,
            InstallAttemptListData::class,
            InstallAttemptRowData::class,
            JoinTargetData::class,
            ProjectBindingRowData::class,
            ProjectTreeEntryData::class,
            ProjectWindowData::class,
            ReleaseOfferData::class,
            ReleaseTargetData::class,
            SupportRecordRowData::class,
            TerminalSignInRowData::class,
            BindingReadiness::class,
            CommandRunStatus::class,
            ConnectionAuditActor::class,
            ConnectionAuditType::class,
            DeviceGrantStatus::class,
            FileWindowStatus::class,
            InstallAttemptStatus::class,
            InvitationMode::class,
            ProjectWindowStatus::class,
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
