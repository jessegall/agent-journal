<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Notifications\Events\NotificationEvent;
use Domain\Notifications\Http\Filters\NotificationListFilter;
use Domain\Notifications\Models\Notification;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every notification of the signed-in actor, newest number first: the list every notification page shows.
 *
 * @extends ListPageLayout<Notification>
 */
abstract class NotificationsPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Override]
    final public function title(): string
    {
        return __('notifications.title');
    }

    #[Override]
    final public function component(): string
    {
        return 'notifications/Index';
    }

    #[Override]
    final protected function topComponent(): Option
    {
        return new Some(PageComponentData::ofPage(self::class, 'components/layout/NotificationAlerts'));
    }

    #[Override]
    final protected function query(): ListSource
    {
        $actorId = $this->current->actor()->actorId();

        return new ListQuery(Notification::query()->addressedTo($actorId)->newestNumberFirst());
    }

    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(
            Icon::Activity,
            __('notifications.empty_notice.title'),
            __('notifications.empty_notice.text'),
        );
    }

    #[Override]
    final protected function filterType(): Option
    {
        return new Some(NotificationListFilter::class);
    }

    #[Override]
    final protected function actions(): PageActionSetData
    {
        $readAll = PageActionData::post(__('notifications.actions.label'), route('notifications.unread.update'));

        return PageActionSetData::onlyMenu([$readAll]);
    }

    #[Override]
    final protected function ways(): array
    {
        return [];
    }

    #[Override]
    final protected function landingLine(): Option
    {
        $count = Notification::query()->unreadFor($this->current->actor()->actorId())->count();

        return new Some(trans_choice('notifications.landing.line', $count, ['count' => $count]));
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('notifications.index');
    }
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function filterReloadSignals(): array
    {
        return [NotificationEvent::class];
    }

}
