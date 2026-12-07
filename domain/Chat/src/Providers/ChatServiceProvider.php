<?php

declare(strict_types=1);

namespace Domain\Chat\Providers;

use App\Domains\ScriptClassRegistry;
use Domain\Chat\Events\DockChanged;
use App\Access\Contracts\GrantRegistry;
use App\Access\Contracts\ReadEntitlementRegistry;
use App\Access\Dtos\ReadEntitlement;
use App\Agents\Models\AgentRestart;
use App\Bus\FactCodecRegistry;
use App\Http\ChildPages\ChildPageRegistry;
use App\Http\Home\HomeSourceRegistry;
use App\Http\Layouts\Agents\AgentShowPageLayout;
use Domain\Profiles\Http\Pages\Profiles\Script\ProfileScriptPage;
use App\Http\Sharing\ShellPropsRegistry;
use App\Inboxes\Contracts\DepartingInboxSource;
use App\Inboxes\Contracts\InboxMemberRouteRegistry;
use App\Inboxes\Contracts\ProblemHandoff;
use App\Notifications\Contracts\NotificationTargetRegistry as NotificationTargetRegistryContract;
use App\Processes\Models\ProcessRun;
use App\Support\ProjectCode;
use App\Support\Resolver\ResolverContextStack;
use App\Support\Types\TypeScriptProviderRegistry;
use Domain\Chat\Contracts\Docking\CardEncoder as CardEncoderContract;
use Domain\Chat\Contracts\Docking\DestinationGate as DestinationGateContract;
use Domain\Chat\Contracts\Docking\DockRegistry as DockRegistrationContract;
use Domain\Chat\Contracts\Docking\FallbackDockFinder as FallbackDockFinderContract;
use Domain\Chat\Dtos\DockedOutput;
use Domain\Chat\Http\ChatPanelReader;
use Domain\Chat\Http\Layouts\Agents\AgentSheetPageLayout;
use Domain\Chat\Http\Pages\Agents\AgentChatsPage;
use Domain\Chat\Http\Pages\Agents\Sheets\AgentActivitySheetPage;
use Domain\Chat\Http\Pages\Agents\Sheets\AgentTerminalSheetPage;
use Domain\Chat\Http\Pages\Chat\ChatActivityPage;
use Domain\Chat\Http\Pages\Chat\ChatPage;
use Domain\Chat\Http\Pages\Chat\ChatTerminalPage;
use Domain\Chat\Http\Support\ChatHomeSource;
use Domain\Chat\Http\Support\ChatOfAgent;
use Domain\Chat\Http\Support\ScriptEditorChatPanel;
use Domain\Chat\Listeners\RecordChatMark;
use Domain\Chat\Models\ActivityMark;
use Domain\Chat\Policies\MessagePinPolicy;
use Domain\Chat\Queries\QuestionNotificationTargetQuery;
use Domain\Chat\Support\ChatDepartureService;
use Domain\Chat\Support\ChatProblemHandoff;
use Domain\Chat\Support\Docking\ActivityMarkDockableProvider;
use Domain\Chat\Support\Docking\DestinationGate;
use Domain\Chat\Support\Docking\DockedActivityMark;
use Domain\Chat\Support\Docking\DockedRestart;
use Domain\Chat\Support\Docking\DockedRun;
use Domain\Chat\Support\Docking\DockRegistry;
use Domain\Chat\Support\Docking\FallbackDockFinder;
use Domain\Chat\Support\Docking\OutputDockableProvider;
use Domain\Chat\Support\Docking\RestartDockableProvider;
use Domain\Chat\Support\Docking\RunDockableProvider;
use Domain\Chat\Support\Marks\ChatMarkRegistry;
use Domain\Chat\Support\RunPresentationCodec;
use Domain\Chat\Support\ViewerChatResolver;
use Domain\Chat\Support\Wire\CardEncoder;
use Domain\Chat\Support\Wire\DockNodeTypeWriter;
use Domain\Chat\Support\Wire\ElementMap;
use Domain\Questions\Dtos\QuestionNotificationKey;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\ServiceProvider;

/**
 * Chat's journal dock commands and their signed routes, a session that can no longer take a message shown as a form
 * error on Chat's composer, and the docking the chat owns: the registry of dockable types with the process runs and
 * outputs it docks, the card wire and its TypeScript, and Add to chat on every window that shows a record.
 */
final class ChatServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->registerDocking();
        $this->app->bind(ProblemHandoff::class, ChatProblemHandoff::class);
        $this->app->scoped(ViewerChatResolver::class, self::viewerChatResolver(...));
        $this->app->bind(DepartingInboxSource::class, ChatDepartureService::class);
    }

    public function boot(
        ScriptClassRegistry $scriptClasses,
        ShellPropsRegistry $shellProps,
        ReadEntitlementRegistry $reads,
        GrantRegistry $members,
        InboxMemberRouteRegistry $memberRoutes,
        NotificationTargetRegistryContract $notificationTargets,
        DockRegistrationContract $docks,
        ChatMarkRegistry $marks,
        HomeSourceRegistry $homeSources,
        ChildPageRegistry $children,
        FactCodecRegistry $codecs,
    ): void {
        $scriptClasses->register(DockChanged::class);

        $this->registerSources($shellProps, $marks, $codecs, $homeSources);
        $this->registerDockSources($docks);
        $this->registerMembership($members, $memberRoutes, $notificationTargets);

        $reads->declare('dock_list', ReadEntitlement::resolver());
        $this->registerPages($children);
        $this->commands(ProjectCode::consoleCommandsBeside(__DIR__));
    }

    /**
     * What the chat adds to every page and the home page: its shell values, its chat marks and its run codec.
     */
    private function registerSources(
        ShellPropsRegistry $shellProps,
        ChatMarkRegistry $marks,
        FactCodecRegistry $codecs,
        HomeSourceRegistry $homeSources,
    ): void {
        $shellProps->add(ChatPanelReader::class);
        RecordChatMark::registerMarks($marks);
        $codecs->register(RunPresentationCodec::class);
        $homeSources->add(ChatHomeSource::class);
    }

    private function registerDocking(): void
    {
        $this->app->bind(DockRegistrationContract::class, DockRegistry::class);
        $this->app->bind(DestinationGateContract::class, DestinationGate::class);
        $this->app->bind(CardEncoderContract::class, CardEncoder::class);
        $this->app->bind(FallbackDockFinderContract::class, FallbackDockFinder::class);
        $this->app->singleton(ElementMap::class, ElementMap::standard(...));
        $this->app->singleton(ChatMarkRegistry::class);
        $this->app->make(TypeScriptProviderRegistry::class)->add(DockNodeTypeWriter::class);
    }

    private function registerDockSources(DockRegistrationContract $docks): void
    {
        $docks->register(ProcessRun::linkType(), DockedRun::class, RunDockableProvider::class);
        $docks->register(AgentRestart::linkType(), DockedRestart::class, RestartDockableProvider::class);
        $docks->register(ActivityMark::linkType(), DockedActivityMark::class, ActivityMarkDockableProvider::class);
        $docks->register(OutputDockableProvider::DOCK_TYPE, DockedOutput::class, OutputDockableProvider::class);
    }

    private function registerMembership(
        GrantRegistry $members,
        InboxMemberRouteRegistry $routes,
        NotificationTargetRegistryContract $notificationTargets,
    ): void {
        $members->allow(GrantRegistry::INBOX_MEMBER, MessagePinPolicy::class);
        $routes->open('chat.');
        $notificationTargets->register(QuestionNotificationKey::target(), QuestionNotificationTargetQuery::class);
    }

    private function registerPages(ChildPageRegistry $children): void
    {
        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/pages.php');
        $children->addPanel(ProfileScriptPage::class, ScriptEditorChatPanel::class);
        $children->addActions(AgentShowPageLayout::class, ChatOfAgent::class);

        $children->add(AgentShowPageLayout::class, AgentChatsPage::class);
        $children->registerParentRoute(ChatPage::class, ChatPage::ROUTE);
        $children->add(ChatPage::class, ChatTerminalPage::class);
        $children->add(ChatPage::class, ChatActivityPage::class);
        $children->add(AgentSheetPageLayout::class, AgentTerminalSheetPage::class);
        $children->add(AgentSheetPageLayout::class, AgentActivitySheetPage::class);
    }

    /**
     * The viewer's chats, built with their scoped readers in the request's resolver context.
     */
    private static function viewerChatResolver(Container $app): ViewerChatResolver
    {
        $context = $app->make(ResolverContextStack::class)->current();

        return ViewerChatResolver::within($context);
    }
}
