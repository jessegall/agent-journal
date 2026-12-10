<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Pages\Reminders;

use App\Access\Exceptions\ActorNotAllowed;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use App\Http\Dtos\ListSubject;
use App\Http\Enums\PageData;
use App\Http\Layouts\ListPage\ListPageLayout;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Concerns\MakesItemsOneByOne;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use Domain\Reminders\Http\View\ReminderListItemData;
use Domain\Reminders\Models\Reminder;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Reminders page: the calling actor's reminders, open ones first by due time, a page at a time, each drawn by the
 * reminder row so its due time shows in the viewer's own time.
 *
 * @extends ListPageLayout<Reminder>
 */
#[TypeScript]
final class RemindersPage extends ListPageLayout
{
    use MakesItemsOneByOne;

    public const string COMPONENT = 'reminders/Index';

    public function __construct(
        #[Hidden, FromContainer(CurrentActor::class)]
        public readonly CurrentActor $actors,
        #[Hidden, FromContainer(Gate::class)]
        public readonly Gate $gate,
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
     * The calling actor's own reminders, once the actor may read reminders at all; nobody reads another actor's.
     *
     * @throws ActorNotAllowed
     */
    protected function query(): Builder
    {
        if ($this->gate->denies(AccessType::View->ability(), Reminder::class)) {
            throw ActorNotAllowed::to(AccessType::View, 'reminder');
        }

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
