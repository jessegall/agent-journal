<?php

declare(strict_types=1);

namespace Domain\Notifications;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\ModelSearch;
use App\Enums\Icon;
use App\Http\AppContext\Contracts\SharedPropsProvider;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Commands\DeleteNotification\DeleteNotificationCommand;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Http\Data\NotificationBellPropsData;
use Domain\Notifications\Http\Pages\NotificationShowPage;
use Domain\Notifications\Http\Pages\NotificationsIndexPage;
use Domain\Notifications\Mcp\Tools\CreateNotificationTool;
use Domain\Notifications\Mcp\Tools\DeleteNotificationTool;
use Domain\Notifications\Mcp\Tools\UpdateNotificationTool;
use Domain\Notifications\Models\Notification;
use Override;

/**
 * The Notifications domain: a notice for one actor: what happened, in a title and a line, until they have read it.
 */
final readonly class NotificationsDomain implements Domain, ScreenProvider, SharedPropsProvider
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
        return new DependencyDeclaration();
    }

    /**
     * The one class other domains read and write it through.
     *
     * @return class-string<Contracts\NotificationsApi>
     */
    public function api(): string
    {
        return NotificationsApi::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function commands(): array
    {
        return [CreateNotificationCommand::class, UpdateNotificationCommand::class, DeleteNotificationCommand::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tools(): array
    {
        return [CreateNotificationTool::class, UpdateNotificationTool::class, DeleteNotificationTool::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listeners(): array
    {
        return [];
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
    public function screens(): array
    {
        return [NotificationsIndexPage::class, NotificationShowPage::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordTypes(): array
    {
        return ['notification' => Notification::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new ModelSearch(Notification::class);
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
    public function states(): array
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
        ));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sharedProps(): array
    {
        return [NotificationBellPropsData::from([])];
    }
}
