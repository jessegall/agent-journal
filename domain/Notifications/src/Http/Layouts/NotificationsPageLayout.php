<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Notifications\Http\Filters\NotificationListFilter;
use Domain\Notifications\Models\Notification;
use Override;
use PhpOption\Option;
use PhpOption\Some;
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

    /**
     * The dialog of the Mark all read action.
     */
    private const string READ_ALL = 'notifications.read-all';

    #[Override]
    final public function title(): string
    {
        return __('notifications.title');
    }

    #[Override]
    final protected function query(): ListQuery
    {
        return new ListQuery(Notification::query()->addressedTo($this->current->actor()->getKey())->newestNumberFirst());
    }

    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Activity,
            'title' => __('notifications.empty_notice.title'),
            'text' => __('notifications.empty_notice.text'),
        ]);
    }

    #[Override]
    final protected function filterType(): Option
    {
        return new Some(NotificationListFilter::class);
    }

    #[Override]
    final protected function actions(): PageActionSetData
    {
        $readAll = PageActionData::dialog(__('notifications.actions.label'), self::READ_ALL);

        return PageActionSetData::withOptions($readAll, []);
    }

    #[Override]
    final protected function ways(): array
    {
        return [];
    }

    #[Override]
    final protected function landingLine(): Option
    {
        $count = Notification::query()->unreadFor($this->current->actor()->getKey())->count();

        return new Some(trans_choice('notifications.landing.line', $count, ['count' => $count]));
    }

    #[Override]
    final protected function creationForms(): array
    {
        $url = route('notifications.unread.update');
        $form = CreationFormData::of(self::READ_ALL, __('notifications.creation_forms.title'), [], __('notifications.creation_forms.submit'), $url);

        return [
            $form,
        ];
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('notifications.index');
    }
}
