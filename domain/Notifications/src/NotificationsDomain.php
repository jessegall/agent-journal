<?php

declare(strict_types=1);

namespace Domain\Notifications;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationHandler;
use Domain\Notifications\Commands\DeleteNotification\DeleteNotificationCommand;
use Domain\Notifications\Commands\DeleteNotification\DeleteNotificationHandler;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationHandler;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Data\UpdateNotificationData;
use Domain\Notifications\Mcp\Tools\CreateNotificationTool;
use Domain\Notifications\Mcp\Tools\DeleteNotificationTool;
use Domain\Notifications\Mcp\Tools\UpdateNotificationTool;
use Domain\Notifications\Models\Notification;
use Domain\Notifications\Resources\NotificationResource;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * The Notifications domain: a notice for one actor: what happened, in a title and a line, until they have read it. The one way in for every other part.
 */
final readonly class NotificationsDomain implements Domain
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [];
    }

    public function handlers(): array
    {
        return [
            CreateNotificationHandler::class,
            UpdateNotificationHandler::class,
            DeleteNotificationHandler::class,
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
        return [dirname(__DIR__).'/routes/web.php'];
    }

    public function recordTypes(): array
    {
        return ['notification' => Notification::class];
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
        return Navigation::of(
            new NavigationItem('notifications.index', 'Notifications', Icon::Records),
        );
    }

    // ----------[ Reads ]----------

    /**
     * The notification with the id, if there is one.
     *
     * @return Option<Notification>
     */
    public function find(string $id): Option
    {
        return Notification::findById($id);
    }

    /**
     * Gives the notification with the id, and fails when there is none.
     */
    public function findOrFail(string $id): Notification
    {
        return Notification::query()->withId($id)->firstOrFail();
    }

    /**
     * Every notification, newest number first, for a list page to page.
     *
     * @return Builder<Notification>
     */
    public function listQuery(): Builder
    {
        return Notification::query()->newestNumberFirst();
    }

    // ----------[ Writes ]----------

    /**
     * Creates a notification for the actor and gives back its resource.
     */
    public function create(Actor $actor, CreateNotificationData $data): NotificationResource
    {
        return $this->commands->dispatch(new CreateNotificationCommand($actor->getKey(), $data));
    }

    /**
     * Updates the notification and gives back its resource.
     */
    public function update(Actor $actor, string $notificationId, UpdateNotificationData $data): NotificationResource
    {
        return $this->commands->dispatch(new UpdateNotificationCommand($actor->getKey(), $notificationId, $data));
    }

    /**
     * Deletes the notification.
     */
    public function delete(Actor $actor, string $notificationId): void
    {
        $this->commands->dispatch(new DeleteNotificationCommand($actor->getKey(), $notificationId));
    }
}
