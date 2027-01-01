# Pages

A page is one PHP class. It names its address, and its properties are what the browser gets. You write no controller and
no route file. For a list, and for a page about one record, the journal has the Vue files, so you write only PHP.

| You want | Take |
|---|---|
| a list | a class on `ListPageLayout`: [A list](#a-list) |
| one record beside its list | the same class with `HasRecordReader`: [A page about one record](#a-page-about-one-record) |
| a form | a dialog that fills a command: [A form](#a-form) |
| something that looks like nothing in the journal | [A page with your own Vue file](#a-page-with-your-own-vue-file) |
| a small thing of your own above a list | [One part of your own](#one-part-of-your-own) |
| something beside or over a chat | [A tab and a card in a chat](#a-tab-and-a-card-in-a-chat) |
| an item in a menu | [An item in a menu](#an-item-in-a-menu) |
| an example of your page while it is empty | [An example of a page](examples.md) |

After you add a page, change its address or change what it sends, run `npm run types:generate` and start again:
[the loop](first-extension.md#the-loop) has the commands.

## A page has three things

```php
#[TypeScript]
#[PageRequest(BoxLabelIndexRequest::class)]
#[Route('/box-labels', 'box-labels.index')]
final class BoxLabelsIndexPage extends BoxLabelsPageLayout {}
```

- **`#[Route]`** is the address and its name. Both are unique in the whole journal, so begin them with your domain's name.
  Everybody has to sign in for a page of a domain; a third value takes more middleware.
- **`#[TypeScript]`** gives its Vue file the types of what it sends.
- **Its place in the domain class**, under `pages:`. A page that is not named there has no address.

**Every page and card names a request of its own**, with `#[PageRequest]`, also when it reads nothing from its address.
All of one address family extend one base, `BoxLabelRequest` under `/box-labels` (see
[A page about one record](#a-page-about-one-record)). Each is this small:

**`src/Http/Requests/BoxLabelShowRequest.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request of the page of one label.
 */
#[Scoped]
final class BoxLabelShowRequest extends BoxLabelRequest {}
```

The index page is `BoxLabelIndexRequest`, the sheet `BoxLabelSheetRequest`. A tab or card of a chat stands under `/chats`,
so its request extends `Domain\Chat\Http\Requests\ChatRequest` and carries `#[RequiresOptionalDomain(ChatDomain::class)]`,
as `ChatBoxLabelRequest` and `BoxLabelCardRequest`.


## A list

The list and the page about one record show the same list. So both build on one class of your own:

**`src/Http/Layouts/BoxLabelsPageLayout.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\BoxLabels\Commands\CreateBoxLabel\CreateBoxLabelCommand;
use Domain\BoxLabels\Events\BoxLabelEvent;
use Domain\BoxLabels\Http\BoxLabelFilter;
use Domain\BoxLabels\Models\BoxLabel;
use Override;

/**
 * The list both pages of the labels show, the newest first.
 *
 * @extends ListPageLayout<BoxLabel>
 */
abstract class BoxLabelsPageLayout extends ListPageLayout
{
    #[Override]
    final public function title(): string
    {
        return __('box_labels.title');
    }

    #[Override]
    final protected function query(): ListSource
    {
        return new ListQuery(BoxLabel::query()->latest('number'));
    }

    #[Override]
    final protected function filterType(): Option
    {
        return new Some(BoxLabelFilter::class);
    }

    #[Override]
    final protected function filterReloadSignals(): array
    {
        return [BoxLabelEvent::class];
    }

    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(Icon::Lines, __('box_labels.empty.title'), __('box_labels.empty.text'));
    }

    #[Override]
    final protected function actions(): PageActionSetData
    {
        return PageActionSetData::withPrimary(
            PageActionData::dialog(__('box_labels.new'), DialogReferenceData::to(CreateBoxLabelCommand::class)),
        );
    }

    #[Override]
    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::text('title', __('box_labels.field'), __('box_labels.field')),
            CreationFieldData::multiline('note', __('box_labels.note'), __('box_labels.note')),
        ];

        return [
            CreationFormData::forCommand(
                CreateBoxLabelCommand::class,
                __('box_labels.new'),
                $fields,
                __('box_labels.create'),
            ),
        ];
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('box-labels.index');
    }

    #[Override]
    final protected function wayLine(): string
    {
        return __('box_labels.way');
    }
}
```

What each row shows stands on the model, as the same record can also stand in a list of another page:

**`src/Models/BoxLabel.php`**, a part

```php
#[Override]
public function toListItem(): ListPageItemData
{
    return BoxLabelListItemData::from($this);
}
```

`IconStatus` colours the icon: `Open`, `Working`, `Waiting`, `Resting`, `Testing`, `Done`, `Cancelled`, `Failed`,
`Faint` or `Loading`.

Paging and searching are there by themselves. The search looks in the columns of `#[Searchable]` on the model.

More that a list can have. Override the method in your layout:

| Method | What it adds |
|---|---|
| `filterType()` | filters: see below |
| `filterReloadSignals()` | the events after which the filters are read again, as their counts change |
| `statusType()` | groups by status, as with plans: see below |
| `sections()` and `sectionOf()` | groups with a heading that you make yourself |
| `landingLine()`, `landingSections()` | more on the page beside the list while no record is chosen |
| `views()` | links to other pages of the same subject |
| `note()` | a line above the rows |
| `topComponent()` | a Vue file of yours above the rows: [below](#one-part-of-your-own) |
| `itemComponent()` | a Vue file of yours for each row |
| `isSearchable()` | `false` takes the search field away |

### Groups by status

Has your record a column `status`? Name its enum in your layout, and the list stands in groups:

```php
#[Override]
final protected function statusType(): Option
{
    return new Some(BoxLabelStatus::class);
}
```

The enum then says in which group each status stands:

```php
use App\Http\Data\ListItemGroupData;
use App\Http\Pages\Contracts\ListedStatus;

enum BoxLabelStatus: string implements ListedStatus
{
    private const array GROUP_ORDER = [self::Open, self::Printed, self::Gone];

    #[Override]
    public function group(): ListItemGroupData
    {
        return ListItemGroupData::ofStatus($this, $this->label(), self::GROUP_ORDER, isFolded: $this->isEnded());
    }
}
```

Two statuses may share a group: give both the same case as the first value. A folded group opens when somebody presses it.

### Filters

A filter is an enum. The first case is the one people see when they open the page.

**`src/Http/BoxLabelFilter.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Http;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Filters\Contracts\ListFilter;
use Domain\BoxLabels\Enums\BoxLabelStatus;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Which labels the list shows.
 */
enum BoxLabelFilter: string implements ListFilter
{
    use ComparesSelf;
    case All = 'all';
    case Open = 'open';
    case Printed = 'printed';

    #[Override]
    public function label(): string
    {
        return match ($this) {
            self::All => __('box_labels.filter.all'),
            self::Open => BoxLabelStatus::Open->label(),
            self::Printed => BoxLabelStatus::Printed->label(),
        };
    }

    #[Override]
    public function filter(Builder $query): void
    {
        match ($this) {
            self::All => null,
            self::Open => $query->scopes(['withStatuses' => [BoxLabelStatus::Open]]),
            self::Printed => $query->scopes(['withStatuses' => [BoxLabelStatus::Printed]]),
        };
    }
}
```

The scope `withStatuses` stands on the model.

## A page about one record

The page adds two things to the list: which record the address names, and how it is shown.

**`src/Http/Pages/BoxLabelShowPage.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Http\Pages;

use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\BoxLabels\Http\Layouts\BoxLabelsPageLayout;
use Domain\BoxLabels\Http\Requests\BoxLabelRequest;
use Domain\BoxLabels\Http\Requests\BoxLabelShowRequest;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One label beside the list.
 */
#[TypeScript]
#[PageRequest(BoxLabelShowRequest::class)]
#[Route('/box-labels/{label}', 'box-labels.show')]
final class BoxLabelShowPage extends BoxLabelsPageLayout
{
    use HasRecordReader;

    #[Hidden, FromContainer(BoxLabelRequest::class)]
    public BoxLabelRequest $request;

    #[RecordReader(BoxLabelRequest::class)]
    public LiveProp|RecordReaderData $reader;
}
```

The request finds the record, and answers "not found" when it is not there:

**`src/Http/Requests/BoxLabelRequest.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\BoxLabels\Models\BoxLabel;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one label.
 */
#[Scoped]
class BoxLabelRequest extends RecordRequest
{
    /**
     * The label the address names; "not found" when there is none.
     */
    #[Override]
    public function record(): BoxLabel
    {
        return BoxLabel::query()->findOrFail($this->recordId());
    }

    #[Override]
    protected function routeParameter(): string
    {
        return 'label';
    }
}
```

What the page shows stands on the model, in `toRecordReader()`. A small class of its own keeps the model short:

**`src/Data/BoxLabelReaderData.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Data;

use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use Domain\BoxLabels\Models\BoxLabel;

/**
 * What the page of one label shows.
 */
final class BoxLabelReaderData extends RecordReaderData
{
    /**
     * The label with its status and its note.
     */
    public static function fromBoxLabel(BoxLabel $label): RecordReaderData
    {
        $meta = __('box_labels.line', ['number' => $label->number, 'status' => $label->status->label()]);

        return self::ofStatus($label->title, Icon::Lines, $label->status->iconStatus(), $meta)
            ->withBody($label->note->getOrElse(''));
    }
}
```

`RecordReaderData` has more: `withMarkdownBody()`, `withField()`, `withTimeField()`, `withLinkedField()`,
`withSection()`, `withFactSection()`, `withPills()` and `withNotice()`.

The row of the list is built the same way:

**`src/Data/BoxLabelListItemData.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\BoxLabels\Models\BoxLabel;

/**
 * A box label as an item of its list, built from the model.
 */
final class BoxLabelListItemData extends ListPageItemData
{
    /**
     * The label as a row of the list.
     */
    public static function fromBoxLabel(BoxLabel $boxLabel): ListPageItemData
    {
        return self::atRoute($boxLabel->id, $boxLabel->title, Icon::Lines, 'box-labels.show')->withLine(__('box_labels.line', [
            'number' => $boxLabel->number,
            'status' => $boxLabel->status->label(),
        ]))->withIconStatus($boxLabel->status->iconStatus(), $boxLabel->status->label());
    }
}
```

The model names both in one line each:

```php
#[Override]
public function toRecordReader(): RecordReaderData
{
    return BoxLabelReaderData::from($this);
}

#[Override]
public function recordActions(): RecordActionsData
{
    return BoxLabelActionsData::from($this);
}
```

## What users can do with a record

`recordActions()` gives the steps of one record. They stand on its page and in the menu of its row.

A step that depends on the status is a case of an enum:

**`src/Http/BoxLabelAction.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Http;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use App\Http\Pages\Contracts\RecordAction;
use Domain\BoxLabels\Commands\UpdateBoxLabel\UpdateBoxLabelCommand;
use Domain\BoxLabels\Enums\BoxLabelStatus;
use Override;

/**
 * A step a label can take.
 */
enum BoxLabelAction: string implements RecordAction
{
    use ComparesSelf;
    case Print = 'print';
    case SendOut = 'send_out';

    /**
     * The steps a label with this status offers, the leading one first.
     *
     * @param  BoxLabelStatus  $status
     * @return list<self>
     */
    public static function offeredFor(BoxLabelStatus $status): array
    {
        return match ($status) {
            BoxLabelStatus::Open => [self::Print],
            BoxLabelStatus::Printed => [self::SendOut],
            BoxLabelStatus::Gone => [],
        };
    }

    /**
     * Adds the button of the step.
     */
    #[Override]
    public function addTo(RecordActionsData $actions, string $recordId): RecordActionsData
    {
        $values = ['status' => $this->status()];

        return $actions->withPrimaryAction(
            PageActionData::ofCommand($this->label(), UpdateBoxLabelCommand::class, $recordId, $values),
        );
    }

    /**
     * The word on the button.
     */
    public function label(): string
    {
        return match ($this) {
            self::Print => __('box_labels.action.print'),
            self::SendOut => __('box_labels.action.send_out'),
        };
    }

    /**
     * The status the step gives the label.
     */
    private function status(): BoxLabelStatus
    {
        return match ($this) {
            self::Print => BoxLabelStatus::Printed,
            self::SendOut => BoxLabelStatus::Gone,
        };
    }
}
```

Together with Edit and Delete:

**`src/Data/BoxLabelActionsData.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Data;

use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\RecordActionsData;
use Domain\BoxLabels\Commands\DeleteBoxLabel\DeleteBoxLabelCommand;
use Domain\BoxLabels\Commands\UpdateBoxLabel\UpdateBoxLabelCommand;
use Domain\BoxLabels\Http\BoxLabelAction;
use Domain\BoxLabels\Models\BoxLabel;

/**
 * What a user can do with one label: the menu of its row and the buttons on its page.
 */
final class BoxLabelActionsData extends RecordActionsData
{
    /**
     * The steps its status allows, then Edit, then Delete.
     */
    public static function fromBoxLabel(BoxLabel $label): RecordActionsData
    {
        $edit = CreationFormData::of(
            DialogReferenceData::to(UpdateBoxLabelCommand::class),
            __('box_labels.edit'),
            [
                CreationFieldData::text(
                    'title',
                    __('box_labels.field'),
                    __('box_labels.field'),
                    value: Option::fromValue($label->title),
                ),
                CreationFieldData::multiline(
                    'note',
                    __('box_labels.note'),
                    __('box_labels.note'),
                    $label->note,
                ),
            ],
            __('box_labels.save'),
            ReaderActionAddress::of(UpdateBoxLabelCommand::class, $label->id),
        );

        return self::offered(BoxLabelAction::offeredFor($label->status), $label->id)
            ->withForm(__('box_labels.edit'), $edit)
            ->withDelete(
                DeleteBoxLabelCommand::class,
                $label->id,
                __('box_labels.delete_question'),
                __('box_labels.deleted'),
            );
    }
}
```

Every action runs a command, so the button, the tool for agents and your own code do exactly the same.

`PageActionData` makes the button. The ones you use most:

| Method | What it does |
|---|---|
| `ofCommand($label, $command, $id, $values)` | runs the command on the record, with values you fix |
| `post($label, $address)` | runs a command without a record; `ReaderActionAddress::withoutRecord()` makes the address |
| `dialog($label, DialogReferenceData::to($command))` | opens the form of that command |
| `visit($label, $address)` | opens a page |
| `download($label, $address)` | saves a file |

Add `->withConfirm('Delete this label?')` for a question first, `->withIcon(Icon::Lines)` for an icon, and
`->withDisabledReason('…')` for a button that says why it cannot be used now.

## A form

A form fills the data of a command. You saw one in `creationForms()` of the list: `CreationFormData::forCommand()` for
something new. The one behind Edit is made with `CreationFormData::of()`, with the values the record has now.

The name of a field is the name of a property of the command's data. What the rules of the data refuse shows below the
field.

| Field | Method of `CreationFieldData` |
|---|---|
| one line of text | `text($name, $label, $placeholder)` |
| several lines | `multiline($name, $label, $placeholder)` |
| one of a list | `choice($name, $label, $options)` |
| any number of a list | `choices($name, $label, $placeholder, $options, $chosen)` |
| on or off | `toggle($name, $label, $isOn, $hint)` |
| a date and a time | `time($name, $label)` |
| files | `files($name, $label, '.md')` |
| drawn by a Vue file of yours | `drawnBy($name, $label, $component, $placeholder)` |

An option of `choice` is an `App\Http\Data\CreationOptionData`.

## A page with your own Vue file

This page shows the labels to print side by side. Its class says what the browser gets, and which file draws it.

**`src/Http/Pages/BoxLabelsSheetPage.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Http\Pages;

use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Contracts\Screen;
use Domain\BoxLabels\Data\BoxLabelLineData;
use Domain\BoxLabels\Events\BoxLabelEvent;
use Domain\BoxLabels\Http\Requests\BoxLabelSheetRequest;
use Domain\BoxLabels\Http\Resolvers\BoxLabelLineResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The labels to print, side by side as on a sheet of paper.
 */
#[TypeScript]
#[PageRequest(BoxLabelSheetRequest::class)]
#[Route('/box-labels/print/sheet', 'box-labels.sheet')]
final class BoxLabelsSheetPage extends PageObject implements Screen
{
    /**
     * The labels to print, read again when a label changes.
     *
     * @var LiveProp|list<BoxLabelLineData>
     */
    #[DataResolver(BoxLabelLineResolver::class, reloadSignals: [BoxLabelEvent::class])]
    public LiveProp|array $labels;

    /**
     * The title, for the bar at the top and the tab of the browser.
     */
    #[Computed]
    public ClosureLazy|string $title {
        get => Lazy::closure(fn (): string => $this->title());
    }

    #[Override]
    public function title(): string
    {
        return __('box_labels.sheet.title');
    }

    #[Override]
    public function component(): string
    {
        return 'box-labels/Sheet';
    }

    #[Override]
    protected function stepsAbove(): array
    {
        return [BreadcrumbData::to(__('box_labels.title'), route('box-labels.index'))];
    }
}
```

`box-labels/Sheet` is the file `resources/js/pages/box-labels/Sheet.vue` of your package. All packages and the journal
share these names, so put your pages in a folder with the name of your domain.

`stepsAbove()` gives the way back at the top of the page.

**The browser gets the title only as a value.** `title()` alone does not reach it: without `$title` the tab says the
name of your Vue file, or just "Journal". A list and the page of a record send it by themselves.

`#[DataResolver]` names the class that reads the value, and the events after which an open page reads it again:

**`src/Http/Resolvers/BoxLabelLineResolver.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\BoxLabels\Data\BoxLabelLineData;
use Domain\BoxLabels\Enums\BoxLabelStatus;
use Domain\BoxLabels\Models\BoxLabel;
use Override;

/**
 * The labels that still have to be printed, the newest first.
 *
 * @implements PageResolver<list<BoxLabelLineData>>
 */
final readonly class BoxLabelLineResolver implements PageResolver
{
    /**
     * The most labels at once.
     */
    private const int MOST = 60;

    /**
     * @return list<BoxLabelLineData>
     */
    #[Override]
    public function resolve(): array
    {
        $labels = BoxLabel::query()->withStatuses(BoxLabelStatus::Open)->latest('number')->limit(self::MOST)->get();

        return array_values(BoxLabelLineData::collect($labels->all()));
    }

    /**
     * How many labels wait.
     */
    public function count(): int
    {
        return BoxLabel::query()->withStatuses(BoxLabelStatus::Open)->count();
    }
}
```

A class may implement `PageReader<Answer>` instead: `read()` gives the value and `reloadSignals()` its events, so you
leave `reloadSignals:` out. The example extension's `WaitingCountReader` does this for `NotesIndexPage`.

The browser gets no models. Send a data class with exactly what the page draws:

**`src/Data/BoxLabelLineData.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Domain\BoxLabels\Commands\UpdateBoxLabel\UpdateBoxLabelCommand;
use Domain\BoxLabels\Enums\BoxLabelStatus;
use Domain\BoxLabels\Models\BoxLabel;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A label as our own Vue files draw it, with the button that prints it.
 */
#[TypeScript]
final class BoxLabelLineData extends JournalData
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly string $title,
        public readonly string $href,
        public readonly PageActionData $print,
    ) {}

    /**
     * The line of the label.
     */
    public static function fromBoxLabel(BoxLabel $label): self
    {
        return new self($label->id, $label->number, $label->title, $label->address(), self::printAction($label));
    }

    /**
     * The button that marks the label as printed.
     */
    private static function printAction(BoxLabel $label): PageActionData
    {
        $values = ['status' => BoxLabelStatus::Printed];

        return PageActionData::ofCommand(__('box_labels.action.print'), UpdateBoxLabelCommand::class, $label->id, $values);
    }
}
```

And the Vue file:

**`resources/js/pages/box-labels/Sheet.vue`**

```vue
<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import PageHeader from "@components/reader/PageHeader.vue";
import type { BoxLabelLineData } from "@generated/types/boxlabels";

/** The labels to print, side by side as on a sheet of paper. */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    labels: BoxLabelLineData[];
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <div class="flex h-full min-h-0 flex-col">
        <PageHeader :title="title" />
        <div class="min-h-0 flex-1 overflow-y-auto" scroll-region>
            <ul class="grid grid-cols-[repeat(auto-fill,minmax(14rem,1fr))] gap-4 p-6">
                <li v-for="label in labels" :key="label.id" class="rounded-control border border-border p-4">
                    <p class="text-small text-text-3">{{ label.number }}</p>
                    <p class="my-3 text-field font-medium text-text">{{ label.title }}</p>
                    <PageActionButton :action="label.print" is-outlined />
                </li>
            </ul>
        </div>
    </div>
</template>
```

Know this about your Vue files:

- **Draw `PageHeader` first.** It is the bar at the top, with the title and, on a phone, the button that opens the menu.
  Without it a user on a phone cannot leave your page. Your buttons go in its slot `actions`.
- **Mark what scrolls** with the attribute `scroll-region`, as above. A page loaded anew or come back to then stands
  where the reader left it. Add `scroll-stays` to a part that stays from page to page, such as a menu.
- **The types** come from `@generated/types/boxlabels`: the name of your domain in small letters. They are there after
  `npm run types:generate`.
- **The journal's own parts** are in `@components`, such as buttons and icons. Look in `resources/js/components` before
  you make one. [Change what is there](change-the-journal.md#use-the-journals-own-parts) lists the names you can import.
- **Words** come from PHP, with `__()`. The browser's own `translate()` knows only the texts of the journal itself.
- **Colours** are classes such as `text-text`, `text-text-3`, `border-border` and `bg-bg-2`. They follow the light and
  the dark theme by themselves. Write classes in `.vue` files only: Tailwind does not look in the `.ts` files of a
  package.
- **`PageActionButton`** draws a `PageActionData`, with its question, its form and its refusal.
- **Answers to choose from** are drawn by `QuestionChoices`, from `@domain/questions/exports/QuestionChoices.vue`. Give it
  a label, the choices, whether several may be chosen, and a `v-model` of the chosen labels.
- **A type of another domain** comes from its `exports/types`, such as `@domain/chat/exports/types`.

## Reading along with an agent

[`AgentWorkReader`](../../domain/Chat/src/Contracts/AgentWorkReader.php) gives what an agent did and what it and the agent
that started it wrote each other. It gives nothing, not even a number, to a viewer who may not read the agent. Ask for it
in your page or tool and give it the id of the agent.

```php
public LiveProp|array $agentActivity {
    get => DataResolver::liveReadWithLateEvents(
        fn (): array => $this->work->activityOf($this->request->agentId()),
        fn (): array => $this->work->activityEvents($this->request->agentId()),
    );
}
```

The talk is `talkOf` with `talkEvents`. Both lists of names make the page read again for that agent alone. In your Vue
file, `StartedAgentActivity` and `AgentTalk` draw them:

```ts
import { AgentTalk, StartedAgentActivity } from "@domain/chat/exports/agentWork";
```

A line opens to what its tool was given and answered. Declare an `OptionalProp` named `childCalls` for that, which calls
`openedCallOf` with the `call` of the request. The whole page is
[`NotesAgentPage`](../../tests/Fixtures/Packages/test-extension/src/Http/Pages/NotesAgentPage.php).

## A page on the form of a profile

A role, a job or a persona of your own can be a profile underneath, shown on pages of yours with your words. Your list
page takes one of two concerns of Profiles:

| Concern | The page | You fill in |
|---|---|---|
| `HasNewProfileForm` | where one is made | `createHref()`, and `startsFrom()` to start with what a profile holds |
| `HasProfileForm` | where one is changed | `formProfileId()`, and `formActions()` for buttons in the header |

Both draw the form with `return new Some($this->formComponent());` in `slotComponent()`. `formWords()` gives your word
for any text under `profiles.frontend` in Profiles, by its key, and `formSections()` names components of yours that stand
below the form. Changes save by themselves. Create and delete are yours to do: give `ProfilesApi::create()` what the
form posted, and `ProfilesApi::delete()` the id. The small extension does all of it:
[`NotesRoleShowPage`](../../tests/Fixtures/Packages/test-extension/src/Http/Pages/NotesRoleShowPage.php).

## One part of your own

Is the list fine, and do you only want something above it? Let `topComponent()` name a Vue file:

```php
use App\Engine\Data\PageComponentData;

#[Override]
protected function topComponent(): Option
{
    return Some::create(PageComponentData::ofPage(self::class, 'components/notes/NewestNote'));
}
```

That is `resources/js/components/notes/NewestNote.vue` of the package the page stands in. The file gets every property of the
page. Add one with `#[Computed]`, or with `#[DataResolver]` as above. The
[small extension](../../tests/Fixtures/Packages/test-extension) of the journal's own tests does this.

## A tab and a card in a chat

A tab stands beside the chat, and has an address of its own. A card floats over the chat, and opens with a button in its
bar. Both can show the same Vue file.

The tab is a page:

**`src/Http/Pages/ChatBoxLabelsPage.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\BoxLabels\Data\BoxLabelLineData;
use Domain\BoxLabels\Events\BoxLabelEvent;
use Domain\BoxLabels\Http\Requests\ChatBoxLabelRequest;
use Domain\BoxLabels\Http\Resolvers\BoxLabelLineResolver;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Inertia\LiveProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chat with the labels to print in a tab beside it.
 */
#[TypeScript]
#[PageRequest(ChatBoxLabelRequest::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[PanelComponent('components/BoxLabelsPanel')]
#[EmptyNotice('box_labels.sheet.empty_title', 'box_labels.sheet.empty_text')]
#[ChildScreen('box-labels', 'chats.box-labels', 'box_labels.title', Icon::Lines, 60)]
final class ChatBoxLabelsPage extends ChatPanelPageLayout
{
    /**
     * The labels to print, read again when a label changes.
     *
     * @var LiveProp|list<BoxLabelLineData>
     */
    #[DataResolver(BoxLabelLineResolver::class, reloadSignals: [BoxLabelEvent::class])]
    public LiveProp|array $labels;
}
```

The card is not a page, but you name it under `pages:` too:

**`src/Http/Cards/BoxLabelsCard.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Http\Cards;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildCard;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Data\ChildCardBadgeData;
use Domain\BoxLabels\Data\BoxLabelLineData;
use Domain\BoxLabels\Events\BoxLabelEvent;
use Domain\BoxLabels\Http\Requests\BoxLabelCardRequest;
use Domain\BoxLabels\Http\Resolvers\BoxLabelLineResolver;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatCard;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The labels to print, on a card over a chat.
 */
#[TypeScript]
#[PageRequest(BoxLabelCardRequest::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[PanelComponent('components/BoxLabelsPanel')]
#[EmptyNotice('box_labels.sheet.empty_title', 'box_labels.sheet.empty_text')]
#[ChildCard('box-labels', 'chats.box-labels-card', 'box_labels.title', Icon::Lines, 60, isInMenu: true)]
final class BoxLabelsCard extends ChatCard
{
    /**
     * The labels to print, read once the card is open.
     *
     * @var LiveProp|list<BoxLabelLineData>
     */
    #[DataResolver(BoxLabelLineResolver::class, reloadSignals: [BoxLabelEvent::class])]
    public LiveProp|array $labels;

    #[Hidden, FromContainer(BoxLabelLineResolver::class)]
    public BoxLabelLineResolver $openLabels;

    #[Override]
    public function badge(): ChildCardBadgeData
    {
        return ChildCardBadgeData::from(['count' => $this->openLabels->count()]);
    }

    #[Override]
    public static function badgeSignals(): array
    {
        return [BoxLabelEvent::class];
    }
}
```

- `#[ChildScreen]` and `#[ChildCard]` take a key, the name of the route, the key of the label's text, an icon and a
  place in the row. The address follows from the key: `/chats/…/box-labels`.
- `#[PanelComponent]` is a Vue file under `resources/js` of your package.
- `#[EmptyNotice]` is what people read while there is nothing.
- `#[RequiresOptionalDomain]` leaves both out while Chat is switched off.

**`resources/js/components/BoxLabelsPanel.vue`**

```vue
<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import PageActionButton from "@components/button/PageActionButton.vue";
import type { BoxLabelLineData } from "@generated/types/boxlabels";

/** The labels to print, in a tab or on a card of a chat. A card gets them a moment after it opens. */

// ----------[ Setup ]----------

defineProps<{
    labels?: BoxLabelLineData[];
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <ul data-box-labels>
        <li v-for="label in labels ?? []" :key="label.id" class="flex min-h-12 items-center gap-3 px-4">
            <Link :href="label.href" class="min-w-0 flex-1 truncate text-text">{{ label.title }}</Link>
            <PageActionButton :action="label.print" is-quiet />
        </li>
    </ul>
</template>
```

Does your tab only list the records that a chat used? Then `ChatRecordsPanelPageLayout` does more of the work.
`domain/Documents/src/Http/Pages/ChatDocumentsPage.php` is a complete example.

A page can also stand beside a page of another domain, such as a project or a profile. Search `domain` for
`#[ParentPage` to see which layouts take one.

## An item in a menu

A menu is what opens behind the three dots, or with the right mouse button. Every domain can add to every menu:

**`src/Http/Menus/BoxLabelMenuExtension.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Http\Menus;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\BoxLabels\Commands\CreateBoxLabel\CreateBoxLabelCommand;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksDomain;
use Override;

/**
 * Adds "Create label" to the menu of a task.
 */
#[ExtendsMenu(RecordMenu::KEY)]
#[RequiresOptionalDomain(TasksDomain::class)]
final readonly class BoxLabelMenuExtension implements MenuExtension
{
    public function __construct(private TasksApi $tasks) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        foreach (RecordReference::findInText($request->subject)->filter($this->isTask(...)) as $record) {
            foreach ($this->tasks->findById($record->id) as $task) {
                $address = ReaderActionAddress::withoutRecord(CreateBoxLabelCommand::class, ['title' => $task->title]);
                $action = PageActionData::post(__('box_labels.create'), $address);

                return $menu->withGroup(MenuGroupData::ofActions('box-labels', [$action]));
            }
        }

        return $menu;
    }

    /**
     * Whether the record is a task.
     */
    private function isTask(RecordReference $record): bool
    {
        return $record->isOf(Task::class);
    }
}
```

Name it in `extensions:`. The key says which menu. `RecordMenu::KEY` is the menu of every record, so look first whether
it is about the record you want.

| Menu of | Key |
|---|---|
| any record | `App\Http\Menus\RecordMenu::KEY` |
| the open page | `App\Http\Menus\PageMenu::KEY` |
| selected text | `App\Http\Menus\TextMenu::KEY` |
| a block of code | `App\Http\Menus\CodeBlockMenu::KEY` |
| the panel beside a chat | `App\Http\Menus\PanelMenu::KEY` |
| your own account | `Domain\Core\Agents\Http\Menus\AccountMenu::KEY` |
| a chat | `Domain\Chat\Http\Menus\ChatMenu::KEY` |
| a message | `Domain\Chat\Http\Menus\MessageMenu::KEY` |

There are more in `domain/Chat/src/Http/Menus`. The item in the menu at the left is something else: that is
`navigation()` of [the domain class](domain-class.md#the-menu-at-the-left).

## Pages that keep up

An open page follows what others change. Your events do that: `reloadSignals:` of a value, and `#[ReloadSignal]` above
the model for a list and a page about one record. The page then reads only that value again. See
[Commands and events](commands-and-events.md#an-event).

- **Give a group of events a name no other has.** The journal's own notes have a `NoteEvent`, so the small extension
  calls its own `TestNoteEvent`.
- **On the page of one record**, a value reads again only for that record. Name a list of many records beside it
  `results`: that one may read again for any of them.
- **A value of `sharedProps()`** stays as it was until you say which events change it:
  `DataResolver::liveReadOf($this->newestTitles(...), [TestNoteEvent::class])`.

To put a new value on the page without a request, or to show something that moves, see
[Live messages](live-messages.md).

## Words on a screen

Your screens stand between those of the journal, so they use the same words. Write what a good web dashboard writes: the
word GitHub, Linear or Stripe would use, also when it is longer or sounds technical. Never a homemade one.

1. **Does the screen show it already?** Then write nothing.
2. **Is there a usual term?** Use exactly that one: Enter manually, Permissions, Mark done, Select all that apply.
3. **Take out the words in between:** the, a, it, its, your, yourself, there is. "Applying update", not "Applying the
   update".
4. **Do two words do the work of the sentence?** Then they stand there alone. Only a description and an error may be a
   sentence, and then one.

| Text | How it looks | Right | Not |
|---|---|---|---|
| Button | a verb, with its object when needed | Edit ticket | Change it here |
| Status | one or two words | Running · 5 min | It is running now |
| Work that goes on | the verb with three dots, or with its object | Loading… · Checking code | Checking the code |
| Choice | the answer itself | Other | Something else |
| Empty list | "No … yet", and the button that adds one | No active agents | No agent is at work right now. |
| Error | what failed, then what to do | Couldn’t save. Try again. | Your changes were not kept |

Capitals: only the first word and names. No exclamation marks, no "please", no "successfully". When you change a word,
change it on every page, and in the help.
