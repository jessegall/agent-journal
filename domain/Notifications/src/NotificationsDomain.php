<?php

declare(strict_types=1);

namespace Domain\Notifications;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Scripting\Contracts\ScriptRecipientProvider;
use App\Engine\Search\Contracts\SearchProvider;
use App\Enums\Icon;
use App\Http\AppContext\Contracts\SharedPropsProvider;
use App\Http\Pages\ActionDefinition;
use App\Http\Pages\Contracts\ActionMarkProvider;
use App\Http\Pages\Dto\MarkPreview;
use App\Http\Pages\Enums\MarkMoment;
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
use Domain\Notifications\Scripting\UserRecipient;
use Override;

/**
 * The Notifications domain: a notice for one actor: what happened, in a title and a line, until they have read it.
 */
final readonly class NotificationsDomain implements ActionMarkProvider, Domain, ScreenProvider, ScriptRecipientProvider, SharedPropsProvider
{
    #[Override]
    public function title(): string
    {
        return __('notifications.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('notifications.domain.description');
    }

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
    public function actionMarks(): array
    {
        $preview = new MarkPreview(__('notifications.mark.request'), Icon::Bell);

        return [
            new ActionDefinition('notifications', MarkMoment::Request, $preview, isDefault: true),
        ];
    }

    #[Override]
    public function tools(): array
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
    public function screens(): array
    {
        return [
            NotificationsIndexPage::class,
            NotificationShowPage::class,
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

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('notifications.index', __('notifications.navigation.label'), Icon::Bell, section: NavigationSection::Main, position: 50));
    }

    #[Override]
    public function sharedProps(): array
    {
        return [
            NotificationBellPropsData::from([]),
        ];
    }

    #[Override]
    public function scriptRecipients(): array
    {
        return [
            UserRecipient::class,
        ];
    }
}
