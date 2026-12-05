<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Pages\Reminders;

use App\Http\Layouts\ListPage\ListPageLayout;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Concerns\MakesItemsOneByOne;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use Domain\Reminders\Http\View\ReminderListItemData;
use Domain\Reminders\Models\Reminder;
use Domain\Reminders\Repositories\Support\ReminderReader;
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
        #[Hidden, FromContainer(ReminderReader::class)]
        public readonly ReminderReader $reminders,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Reminders';
    }

    protected function query(): Builder
    {
        return $this->reminders->owned();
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

    private function itemOf(Reminder $reminder): ReminderListItemData
    {
        $resource = $reminder->asResource();

        $state = ucfirst($resource->status->value);

        return new ReminderListItemData($resource->id, $resource->title, $resource->dueAt, $state);
    }
}
