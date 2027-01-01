<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Plugins\Data\ProjectDashboardData;
use Domain\Plugins\Events\PluginEvent;
use Domain\Plugins\Http\Requests\ChatDashboardRequest;
use Domain\Plugins\Http\Support\ChatDashboardFinder;
use Domain\Plugins\Http\Support\ChatDashboardLocation;
use Domain\Plugins\Http\Support\ProjectDashboardReader;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The dashboard of a plugin in one column beside a chat whose agent works in the project.
 */
#[TypeScript]
#[PageRequest(ChatDashboardRequest::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[ChildAddress('plugins/{plugin}', 'chats.plugins.show')]
#[PanelComponent('components/panel/ChatDashboardPanel', hasHeader: true)]
#[EmptyNotice('plugins.frontend.dashboard.none', new Some('plugins.frontend.dashboard.none'))]
#[ChildScreen('dashboards', 'chats.plugins.show', 'plugins.dashboard.panel', Icon::Dashboard, 90, isTab: false)]
final class ChatDashboardPage extends ChatPanelPageLayout
{
    #[Hidden, FromContainer(ChatDashboardRequest::class)]
    public ChatDashboardRequest $dashboardRequest;

    #[Hidden, FromContainer(ProjectDashboardReader::class)]
    public ProjectDashboardReader $dashboardReader;

    #[Hidden, FromContainer(ChatDashboardFinder::class)]
    public ChatDashboardFinder $chatDashboards;

    /**
     * The open page of the dashboard, read again after each event of a plugin.
     */
    #[Computed]
    public LiveProp|ProjectDashboardData $dashboard {
        get => DataResolver::liveReadInRecord(
            $this->readDashboard(...),
            [PluginEvent::class],
            $this->dashboardRequest->pluginPlace(),
        );
    }

    /**
     * The dashboard with the page the address names.
     */
    private function readDashboard(): ProjectDashboardData
    {
        $location = new ChatDashboardLocation($this->dashboardRequest->record(), $this->chatDashboards);

        return $this->dashboardReader->read(
            $this->dashboardRequest->choice(),
            $location,
            $this->dashboardRequest->pageKey(),
        );
    }
}
