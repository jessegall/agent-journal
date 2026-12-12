<?php

declare(strict_types=1);

namespace Domain\Notifications;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\AppContext\Contracts\SharedPropsProvider;
use App\Http\Enums\Icon;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Commands\DeleteNotification\DeleteNotificationCommand;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Http\Data\NotificationBellPropsData;
use Domain\Notifications\Mcp\Tools\CreateNotificationTool;
use Domain\Notifications\Mcp\Tools\DeleteNotificationTool;
use Domain\Notifications\Mcp\Tools\UpdateNotificationTool;
use Domain\Notifications\Models\Notification;

/**
 * The Notifications domain: a notice for one actor: what happened, in a title and a line, until they have read it.
 */
final readonly class NotificationsDomain implements Domain, SharedPropsProvider
{
    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [];
    }

    public function api(): string
    {
        return NotificationsApi::class;
    }

    public function commands(): array
    {
        return [
            CreateNotificationCommand::class,
            UpdateNotificationCommand::class,
            DeleteNotificationCommand::class,
        ];
    }

    public function mcpTools(): array
    {
        return [
            CreateNotificationTool::class,
            UpdateNotificationTool::class,
            DeleteNotificationTool::class,
        ];
    }

    public function listeners(): array
    {
        return [];
    }

    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    public function routes(): array
    {
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    public function recordTypes(): array
    {
        return [
            'notification' => Notification::class,
        ];
    }

    public function searchProvider(): SearchProvider
    {
        return new NotificationSearch();
    }

    public function settings(): array
    {
        return [];
    }

    public function states(): array
    {
        return [];
    }

    /**
     * The domain's pages in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('notifications.index', 'Notifications', Icon::Records));
    }

    /**
     * The bell's props: its texts and address, and the unread count that follows the notification events.
     */
    public function sharedProps(): array
    {
        return [
            NotificationBellPropsData::from([]),
        ];
    }

    public function childPages(): array
    {
        return [];
    }
}
