<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Pages\Reminders;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Http\Dtos\ListSubject;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Layouts\ListPage\ListPageLayout;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Http\Pages\ListPage\Concerns\MakesItemsOneByOne;
use App\Deprecated\Http\Pages\ListPage\Data\PageNoticeData;
use Domain\Reminders\Http\View\ReminderListItemData;
use Domain\Reminders\Models\Reminder;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Reminders page: the calling actor's reminders, open ones first by due time, a page at a time, each drawn by the
 * reminder row so its due time shows in the viewer's own time.
 *
 * @extends ListPageLayout<Reminder>
 *
 * @deprecated
 */
#[TypeScript]
final class RemindersPage extends ListPageLayout
{
    use MakesItemsOneByOne;

    public const string COMPONENT = 'reminders/Index';

    public function __construct(
        #[Hidden, FromContainer(CurrentActor::class)]
        public readonly CurrentActor $actors,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Reminders';
    }

    /**
     * The calling actor's own reminders; nobody reads another actor's.
     */
    protected function query(): Builder
    {
        return Reminder::query()->ownedBy($this->actors->actor())->inDueOrder();
    }

    protected function listSubjects(): array
    {
        return [ListSubject::of(PageData::Reminders)];
    }

    protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(
            Icon::Reminder,
            'No reminders yet',
            'A reminder brings something back to you or an agent at the time you choose.',
        );
    }

    protected function itemComponent(): string
    {
        return 'pages/reminders/partials/ReminderItem';
    }

    protected function itemOf(Reminder $reminder): ReminderListItemData
    {
        $resource = $reminder->asResource();

        $state = ucfirst($resource->status->value);

        return new ReminderListItemData($resource->id, $resource->title, $resource->dueAt, $state);
    }
}
