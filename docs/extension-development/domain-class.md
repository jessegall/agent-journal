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
| `states` | what steers an agent; only the first of each tree | [Tools and instructions for agents](agents.md) |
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

Every icon is a case of `App\Enums\Icon`. A domain without a page gives `Navigation::none()`.

## Values for every page

Does each page of the journal need something from you, such as a number beside the bell? Let the domain class implement
`App\Http\AppContext\Contracts\SharedPropsProvider` too:

```php
use App\Http\AppContext\Contracts\SharedPropsProvider;

final readonly class BoxLabelsDomain implements Domain, SharedPropsProvider
{
    // …

    #[Override]
    public function sharedProps(): array
    {
        return [
            'boxLabels' => static fn (): array => [
                'label' => __('box_labels.title'),
                'count' => BoxLabel::query()->count(),
            ],
        ];
    }
}
```

A Vue file reads it as `usePage().props.boxLabels`. Give a function, as here, so the journal asks for the value only when
it sends a page. Use it with care: it costs time on every page. Start the name with that of your domain, as all domains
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
