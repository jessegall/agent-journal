# The domain class

One class stands for your whole extension. It answers what the journal asks each domain, and its attribute names every
class you add. The journal looks nowhere else: a class you forget to name does nothing.

## The attribute `#[Registers]`

```php
#[Registers(
    models: ['box_label' => BoxLabel::class],
    commands: [CreateBoxLabelCommand::class, UpdateBoxLabelCommand::class, DeleteBoxLabelCommand::class],
    tools: [IndexBoxLabelsTool::class, CreateBoxLabelTool::class, UpdateBoxLabelTool::class],
    pages: [BoxLabelsIndexPage::class, BoxLabelShowPage::class],
    extensions: [BoxLabelOverviewSection::class],
)]
final readonly class BoxLabelsDomain implements Domain
```

You leave out what you do not have.

| List | What goes in | More |
|---|---|---|
| `models` | the records others can open or point to, by the name of their type | [Records and tables](records.md) |
| `commands` | every command; the journal finds the handler beside it | [Commands and events](commands-and-events.md) |
| `tools` | what agents can call | [Tools and instructions for agents](agents.md) |
| `states` | what steers an agent | [Drive an agent with states](states.md) |
| `pages` | pages with an address, and tabs beside pages of others | [Pages](pages.md) |
| `extensions` | what you add to the parts of others: a menu item, a line in the overview, a job on a clock | [Work with other domains](other-domains.md) |
| `disables` | what goes out of the journal while your domain runs | [Change what is there](change-the-journal.md) |

The name of a record's type, here `box_label`, is unique in the whole journal, so begin it with the name of your domain.
[How it fits together](how-it-fits.md#names-the-whole-journal-shares) lists the other names that are shared.

## What the class answers

| Method | What you give back |
|---|---|
| `title()` | the name people read, such as "Box labels" |
| `description()` | one sentence about what it does for them |
| `dependencies()` | the domains yours stands on: see below |
| `listeners()` | which class handles which event: [Commands and events](commands-and-events.md) |
| `migrations()` | the folder of your tables, always `dirname(__DIR__).'/database/migrations'` |
| `routes()` | route files of your own; mostly none, as a page names its own address |
| `settings()` | what users can set: [Settings](settings.md) |
| `navigation()` | your places in the menu at the left: see below |

Keep the class to this. The journal makes one of it at the start and asks it often, so it holds no values and does no
work.

## The domains yours stands on

```php
public function dependencies(): DependencyDeclaration
{
    return new DependencyDeclaration(
        required: [ChatDomain::class],
        optional: [TasksDomain::class],
    );
}
```

- **`required`**: without it, yours cannot work. When Chat is switched off, or is not in the list, the journal leaves
  your domain out too.
- **`optional`**: you have something extra for it. Your domain runs without it.

Name every domain whose classes you use.

You mark a class that only makes sense together with an optional domain:

```php
use App\Engine\Domains\Attributes\RequiresOptionalDomain;

#[RequiresOptionalDomain(TasksDomain::class)]
final readonly class BoxLabelFinishedTask
```

While Tasks is off, the journal acts as if this class is not in your lists. That holds for a page, a tool, a listener
and an extension.

Mark the command and its handler too. The `handle()` of a marked class is `void`: nobody may wait for the answer of
something that can be off.

You do not have to name Agents and Inboxes to be safe: they always run. The journal's own domains name them, as it shows
what they use.

## The menu at the left

```php
public function navigation(): Navigation
{
    return Navigation::of(
        new NavigationItem(
            'box-labels.index',
            __('box_labels.navigation.label'),
            Icon::Lines,
            section: NavigationSection::Work,
            position: 40,
        ),
    );
}
```

- The first value is the **name** of the route, not its address.
- `section` is `Main`, `Work`, `Knowledge` or `Projects`. The menu draws them in that order.
- `position` is the place inside the section, the lowest first.
- `children` takes more items, which stand under this one.
- `isInSidebar: false` keeps the page out of the menu, for one that opens in another way.

An icon is a case of `App\Enums\Icon`, or [one of your own](#an-icon-of-your-own). A domain without a page gives
`Navigation::none()`.

### An icon of your own

Name it with your package and the icon, such as `new ExtensionIcon('box-labels:label')` for the package
`acme/box-labels`, and bring one SVG as `resources/js/exports/icons/Label.vue`. The file `GoalFlag.vue` is the icon
`goal-flag`. Build the page files again after you add one.

**`resources/js/exports/icons/Label.vue`**

```vue
<template>
    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
        <path d="M3 2.5h7l3 3v8H3z" />
    </svg>
</template>
```

Draw it in a box of 16, with `currentColor` and no width, height or `stroke-width`: the journal gives the size, the
colour and the line. `App\Engine\Data\ExtensionIcon` goes wherever a record's icon goes: the menu and its rows, a list,
a reader, a link, a card, search (`#[FoundAs(new ExtensionIcon('box-labels:label'), …)]`) and what waits for the user.
A name nobody brings, or of an extension that is off, draws the icon of a record. The help and the marks of your tools in
a chat keep an icon of the journal.

The first page of the menu is also the home page of the journal. Chats has the section `Main` and position 10, so a page
with a lower position there comes before it.

### Change the menu

Your extension can decide the whole menu: the order of every page, the groups and what leaves it, those of other domains
too. Write a class with `NavigationExtension`, and name it in `extensions:`. It gets the menu and gives it back as you
want it:

**`src/Http/WarehouseNavigation.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Http;

use App\Engine\Domains\Contracts\NavigationExtension;
use App\Engine\Domains\Navigation;
use App\Enums\Icon;
use Override;

/**
 * Puts the labels and the shelves of the warehouse first, folds what it seldom needs away under More, and leaves the
 * toolkits out.
 */
final readonly class WarehouseNavigation implements NavigationExtension
{
    #[Override]
    public function arrange(Navigation $navigation): Navigation
    {
        return $navigation
            ->withHeading('box-labels-warehouse', __('box_labels.navigation.warehouse'), ShelfNavigationSource::KEY,
                'documents.index')
            ->withGroup('box-labels-more', __('box_labels.navigation.more'), Icon::Layers, 'skills.index', 'plugins.index')
            ->startingWith('box-labels.index', 'tasks.index', 'box-labels-warehouse')
            ->hiding('toolkits.images.index');
    }
}
```

| Method | What it does |
|---|---|
| `startingWith(…)` | puts these at the front, in the order you name them; the rest keeps its order |
| `withHeading(…)` | puts pages and rows together under a heading, which shows them until a user folds it |
| `withGroup(…)` | puts them together under one row with an icon, which folds them away until a user opens it |
| `hiding(…)` | takes pages out of the menu, also out of a group |

- **A page is named by its route**, such as `plans.index`, and a group by the first value you gave it. The domain class of
  each domain shows the routes of its pages.
- **A new group stands at the end.** Name it in `startingWith` to put it elsewhere, as the heading above.
- **What you do not name keeps its place**, so the page of a domain that is added later still shows.
- **Hiding closes nothing.** The page keeps its address, and links to it still work. To close a page to some users,
  write [who sees it](#who-sees-a-page); to take it away for everyone, name it in
  [`disables:`](change-the-journal.md#something-gone).
- **A name that is not there is passed over**, as its domain can be off.
- **Help, Settings and Users stay where they are.** Nobody can hide or move them, so a user can always switch your
  extension off.
- **Several extensions?** Each gets the menu the one before it made, in the order of `config/journal.php`.
- **Switched off, everything is back** as it was.

The journal asks for the menu on every page, so do not read the database here. Rows that come from the database have a
contract of their own.

### Rows of your own records

The menu can show a row for each of your records, such as every shelf of a warehouse: its name, an icon, the page it opens
and a number behind it. Write a class with `NavigationRowSource`, and name it in `extensions:` too:

**`src/Http/ShelfNavigationSource.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\NavigationRowSource;
use App\Engine\Domains\NavigationRow;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Enums\Icon;
use Domain\BoxLabels\Events\BoxLabelEvent;
use Domain\BoxLabels\Models\Shelf;
use Override;

/**
 * A row for each shelf of the viewer, with how many boxes stand on it.
 */
#[ReloadSignal(BoxLabelEvent::class)]
final readonly class ShelfNavigationSource implements NavigationRowSource
{
    public const string KEY = 'box-labels.shelves';

    #[Override]
    public function key(): string
    {
        return self::KEY;
    }

    #[Override]
    public function rowsFor(Actor $viewer, int $offset = 0): array
    {
        return Shelf::query()
            ->forActor($viewer)
            ->listedByName()
            ->window($offset, NavigationRow::LIMIT + 1)
            ->get()
            ->map(static fn (Shelf $shelf): NavigationRow => new NavigationRow(
                $shelf->name,
                Icon::Layers,
                'box-labels.shelves.show',
                ['shelf' => $shelf->id],
                Option::fromValue($shelf->boxes_count),
            ))
            ->values()
            ->all();
    }

    #[Override]
    public function withChildren(Actor $viewer, array $rows): array
    {
        return $rows;
    }

    #[Override]
    public function listRoute(): string
    {
        return 'box-labels.shelves.index';
    }
}
```

`Shelf` is a second record of your own, made as `BoxLabel` is. A query is filtered and ordered through scopes of the
model, here these two:

```php
/**
 * Keeps the shelves in the order of their names.
 *
 * @param  Builder<self>  $query
 */
#[Scope]
protected function listedByName(Builder $query): void
{
    $query->orderBy('name')->orderBy('id');
}

/**
 * Keeps the shelves from the offset on, at most that many.
 *
 * @param  Builder<self>  $query
 * @param  int  $offset
 * @param  int  $most
 */
#[Scope]
protected function window(Builder $query, int $offset, int $most): void
{
    $query->offset($offset)->limit($most);
}
```

- **Give only what this user may see.** `$viewer` is who looks at the page.
- **`#[ReloadSignal]`** names the events after which the rows are another. A browser reads them once, keeps them while the
  user goes from page to page, and reads them again only after such an event. Without the mark they never change.
- **A change does not bring the new number along.** The open tabs read the rows again, at most once every two seconds,
  and a hidden tab waits until somebody looks at it.
- **Leave the number out** when there is nothing to count. A 0 shows nothing.
- **At most 20 rows show.** Read one more, as here, and the menu ends in a row **All** that opens the page of `listRoute()`.
- **Its place** is after the pages, until a `NavigationExtension` names its key. Rows you hide are not read at all.
- **The row of the open page is marked**, also on a page below its address.

A row can hold rows of its own, one level deep, and show what goes on:

```php
new NavigationRow(
    $shelf->name, Icon::Layers, 'box-labels.shelves.show', ['shelf' => $shelf->id],
    rows: $boxRows, mark: new Some(NavigationMark::Running), hint: new Some(__('box_labels.navigation.packing')),
)
```

- **`rows`** fold open with the arrow beside the name; the name still opens the row's page. A user's choice is kept in
  their browser, and a row opens by itself when a row under it is the open page. There is no limit of 20 on them. Give
  them in `withChildren()`, which gets only the rows that show: read them all with one query, never one for each row.
- **`mark`** is `NavigationMark::Running`, a green dot, or `NavigationMark::Queued`, a queue sign.
- **`hint`** says the mark and the number in words, shown on hover and read by a screen reader. Without one a marked row
  says “Running” or “Queued”.

### Rows added to the rows of another

A domain can add to rows that another class puts in the menu, such as the books lent under each shelf. Write a class with
`NavigationRowAddition`, name it in `extensions:`, and give it the `key()` of the rows it adds to:

```php
#[ReloadSignal(LoanEvent::class)]
final readonly class LoanNavigationExtension implements NavigationRowAddition
{
    #[Override]
    public function key(): string
    {
        return ShelfNavigationSource::KEY;
    }

    #[Override]
    public function additionsFor(Actor $viewer, array $rows): NavigationRowAdditions
    {
        // …one query for all the rows, then:
        return new NavigationRowAdditions(under: $under, counts: $counts);
    }
}
```

- **Three things can be added:** rows `above` all of them, rows `under` a row, and a number behind a row (`counts`), which
  is added to the number the row has.
- **A row is named by its place** among the rows you are given, the first one 0.
- **`#[ReloadSignal]`** names your own events, after which the rows are read again.

### A number behind a page

A page of yours in the menu can show a number, such as how many boxes wait to be packed. Write a class with
`NavigationCountSource`, and name it in `extensions:`:

```php
#[ReloadSignal(BoxLabelEvent::class)]
final readonly class WaitingBoxCount implements NavigationCountSource
{
    #[Override]
    public function routes(): array
    {
        return ['box-labels.index'];
    }

    #[Override]
    public function countsFor(Actor $viewer): array
    {
        $count = BoxLabel::query()->forActor($viewer)->withStatuses(BoxLabelStatus::Open)->count();

        return ['box-labels.index' => new NavigationCount($count, waitsOnViewer: true)];
    }
}
```

- **Give numbers for your own pages only.** `routes()` names them, and the menu takes no others.
- **One call gives every number** of the class: count with one query, never one for each page or record.
- **`waitsOnViewer`** draws the number in colour, for what needs this user. Without it the number is quiet.
- **`hint`** says the number in words, shown on hover and read by a screen reader. A 0 shows nothing.
- **`#[ReloadSignal]`** names the events after which the numbers are read again, as for rows.
- **A page that is out of the menu** is not counted.
- **A number that counts what waits in other domains** takes `SignalledNavigationCountSource` instead: its
  `reloadSignals()` gives their events, such as those of `WaitingRecordReader::reloadSignals()`, beside those of the
  attribute.

### Who sees a page

Should some users not get a page? Write a class with `PageVisibility`, and name it in `extensions:`:

```php
use Domain\BoxLabels\Events\MembershipEvent;
use Domain\BoxLabels\Models\Membership;

#[ReloadSignal(MembershipEvent::class)]
final readonly class WarehouseVisibility implements PageVisibility
{
    #[Override]
    public function pagesFor(Actor $viewer): ViewerPages
    {
        return new WarehousePages(Membership::query()->forActor($viewer)->exists());
    }
}

final readonly class WarehousePages implements ViewerPages
{
    public function __construct(private bool $isStaff) {}

    #[Override]
    public function sees(RoutedPage $page): bool
    {
        return $this->isStaff || $page->routeName !== 'chats.index';
    }

    #[Override]
    public function showsInMenu(RoutedPage $page): bool
    {
        return $this->isStaff || $page->routeName !== 'documents.index';
    }
}
```

- **Read in `pagesFor`, answer in `sees` and `showsInMenu`.** `pagesFor` runs once for a viewer; the other two are
  asked once for each link, so they never run a query.
- **A page is its route and the values of its address**, so one record can be closed too:
  `$page->routeName === 'box-labels.shelves.show' && $page->parameters['shelf'] === $id`.
- **A page it does not see is closed**, not only out of the menu: its address gives “not found”, also every address
  under a page of the menu. It leaves the menu, its rows, its numbers, the search and the links in menus.
- **Is it only about a calm menu?** Let `sees` give true and `showsInMenu` false: the page is out of the menu with its
  rows and numbers, and still opens by its address, from a link and from the search.
- **Owners see everything**: `sees` is not asked of them. `showsInMenu` is, so a row you keep out of the menu is gone
  for an owner too, and its page still opens. Every user keeps the help and the settings.
- **`#[ReloadSignal]`** names the events after which the answers are others, so open tabs read the menu again.
- **It guards pages, not actions.** What a button or a tool may do is still up to the [policy](pages.md) of its record.
- **Several classes?** A page shows when all of them say so.

## Values for every page

Does each page of the journal need something from you, such as a number beside the bell? Let the domain class implement
`App\Http\AppContext\Contracts\SharedPropsProvider` too:

```php
use App\Http\AppContext\Contracts\SharedPropsProvider;
use App\Http\Attributes\DataResolver;

final readonly class BoxLabelsDomain implements Domain, SharedPropsProvider
{
    // …

    #[Override]
    public function sharedProps(): array
    {
        return [
            'boxLabels' => DataResolver::liveReadOf(static fn (): array => [
                'label' => __('box_labels.title'),
                'href' => route('box-labels.index'),
                'count' => BoxLabel::query()->count(),
            ], [BoxLabelEvent::class]),
        ];
    }
}
```

A Vue file reads it as `usePage().props.boxLabels`. Give it with the events that change it, as
here: the journal then asks for it only when it sends a page, and an open page reads it again after such an event. Use it with care: it costs time on every page. Start the name with that of your domain, as all domains
share these names. While your domain is off, the value is not there.

## What the journal checks

These mistakes stop the journal, with a message that names the classes:

- two domains name the same type of record;
- two commands have the same class name, in whatever namespace, or two tools the same tool name;
- a command has no handler beside it;
- domains require each other in a circle, or one names a domain twice.

One mistake is quiet. When the code of a class in `domains` is not there, such as before `composer install` ran, the
journal starts without that domain and writes a line in its log.

A domain class that PHP cannot read stops the whole journal, also the pages of others. See
[When something goes wrong](mistakes.md).
