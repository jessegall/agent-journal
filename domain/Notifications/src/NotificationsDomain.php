<?php

declare(strict_types=1);

namespace Domain\Notifications;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Enums\Icon;
use App\Http\AppContext\Contracts\SharedPropsProvider;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Commands\DeleteNotification\DeleteNotificationCommand;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Http\Data\NotificationBellPropsData;
use Domain\Notifications\Mcp\Tools\CreateNotificationTool;
use Domain\Notifications\Mcp\Tools\DeleteNotificationTool;
use Domain\Notifications\Mcp\Tools\UpdateNotificationTool;
use Domain\Notifications\Models\Notification;
use Override;

/**
 * The Notifications domain: a notice for one actor: what happened, in a title and a line, until they have read it.
 */
final readonly class NotificationsDomain implements Domain, SharedPropsProvider
{
    // ----------[ Registration ]----------

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    #[Override]
    public function api(): string
    {
        return NotificationsApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [
            CreateNotificationCommand::class,
            UpdateNotificationCommand::class,
            DeleteNotificationCommand::class,
        ];
    }

    #[Override]
    public function mcpTools(): array
    {
        return [
            CreateNotificationTool::class,
            UpdateNotificationTool::class,
            DeleteNotificationTool::class,
        ];
    }

    #[Override]
    public function listeners(): array
    {
        return [];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    #[Override]
    public function recordTypes(): array
    {
        return [
            'notification' => Notification::class,
        ];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new NotificationSearch();
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function states(): array
    {
        return [];
    }

    /**
     * The domain's pages in the side navigation.
     */
    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('notifications.index', 'Notifications', Icon::Records));
    }

    /**
     * The bell's props: its texts and address, and the unread count that follows the notification events.
     */
    #[Override]
    public function sharedProps(): array
    {
        return [
            NotificationBellPropsData::from([]),
        ];
    }

    #[Override]
    public function pages(): array
    {
        return [];
    }
}
