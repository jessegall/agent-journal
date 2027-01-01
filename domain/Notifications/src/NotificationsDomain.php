<?php

declare(strict_types=1);

namespace Domain\Notifications;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Extensions\Events\ExtensionInstallEnded;
use App\Engine\Storage\Events\DiskRanLow;
use App\Engine\Storage\Events\StorageStayedOverLimit;
use App\Enums\Icon;
use App\Http\AppContext\Contracts\SharedPropsProvider;
use Domain\Artifacts\ArtifactsDomain;
use Domain\Artifacts\Events\ArtifactLeftBroken;
use Domain\Artifacts\Events\ArtifactShared;
use Domain\Artifacts\Events\ArtifactVisitorsCommented;
use Domain\Automation\AutomationDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Agents\Events\AgentNewsLeftUntaken;
use Domain\Core\Agents\Events\AgentNewsTakenAgain;
use Domain\Core\Agents\Events\UnansweredStopsPassed;
use Domain\Notifications\Automation\NoticeExamples;
use Domain\Notifications\Automation\NotifyRecipient;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Commands\DeleteNotification\DeleteNotificationCommand;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Http\Data\NotificationBellPropsData;
use Domain\Notifications\Http\Pages\NotificationShowPage;
use Domain\Notifications\Http\Pages\NotificationsIndexPage;
use Domain\Notifications\Jobs\NotifyOwnersOfLeftOutExtension;
use Domain\Notifications\Jobs\NotifyOwnersOfStoppedService;
use Domain\Notifications\Listeners\NotifyOfBrokenScreens;
use Domain\Notifications\Listeners\NotifyOfEndedInstall;
use Domain\Notifications\Listeners\NotifyOfFullStorage;
use Domain\Notifications\Listeners\NotifyOfLowDisk;
use Domain\Notifications\Listeners\NotifyOfSharedArtifact;
use Domain\Notifications\Listeners\NotifyOfUnansweredStops;
use Domain\Notifications\Listeners\NotifyOfUntakenNews;
use Domain\Notifications\Listeners\NotifyOfVisitorComments;
use Domain\Notifications\Listeners\WithdrawNotificationOfUntakenNews;
use Domain\Notifications\Mcp\Tools\CreateNotificationTool;
use Domain\Notifications\Mcp\Tools\DeleteNotificationTool;
use Domain\Notifications\Mcp\Tools\UpdateNotificationTool;
use Domain\Notifications\Models\Notification;
use Override;

/**
 * The Notifications domain: a notice for one actor: what happened, in a title and a line, until they have read it.
 */
#[Registers(
    models: ['notification' => Notification::class],
    commands: [CreateNotificationCommand::class, UpdateNotificationCommand::class, DeleteNotificationCommand::class],
    tools: [CreateNotificationTool::class, UpdateNotificationTool::class, DeleteNotificationTool::class],
    pages: [NotificationsIndexPage::class, NotificationShowPage::class],
    extensions: [
        NotifyRecipient::class,
        NoticeExamples::class,
        NotifyOwnersOfStoppedService::class,
        NotifyOwnersOfLeftOutExtension::class,
    ],
)]
final readonly class NotificationsDomain implements Domain, SharedPropsProvider
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('notifications.domain.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function description(): string
    {
        return __('notifications.domain.description');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [AgentsDomain::class],
            optional: [ArtifactsDomain::class, AutomationDomain::class],
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listeners(): array
    {
        return [
            AgentNewsLeftUntaken::class => [NotifyOfUntakenNews::class],
            AgentNewsTakenAgain::class => [WithdrawNotificationOfUntakenNews::class],
            UnansweredStopsPassed::class => [NotifyOfUnansweredStops::class],
            ExtensionInstallEnded::class => [NotifyOfEndedInstall::class],
            DiskRanLow::class => [NotifyOfLowDisk::class],
            StorageStayedOverLimit::class => [NotifyOfFullStorage::class],
            ArtifactShared::class => [NotifyOfSharedArtifact::class],
            ArtifactLeftBroken::class => [NotifyOfBrokenScreens::class],
            ArtifactVisitorsCommented::class => [NotifyOfVisitorComments::class],
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function routes(): array
    {
        return [dirname(__DIR__).'/routes/web.php'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settings(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem(
            'notifications.index',
            __('notifications.navigation.label'),
            Icon::Bell,
            section: NavigationSection::Main,
            position: 50,
            isInSidebar: false,
            words: [__('notifications.navigation.words')],
        ));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sharedProps(): array
    {
        return [NotificationBellPropsData::class];
    }
}
