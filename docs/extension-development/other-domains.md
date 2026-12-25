# Work with other domains

Your domain can use what other domains have, and they can use yours. Both go through a front door: a few classes that a
domain offers on purpose. What stands behind it can change in any commit, so stay out of it.

| You want | You use |
|---|---|
| read a record of another domain, or let it do something | its [Api](#use-another-domain) |
| do something after something happened there | its [events](commands-and-events.md#a-listener) |
| add a part to something it shows or decides | [one of its contracts](#add-to-another-domain) |
| let others use your domain | [an Api of your own](#let-others-use-yours) |
| let others add to your domain | [a contract of your own](#let-others-add-to-yours) |

**Say first that you use it.** Name the other domain in `dependencies()`, as `required:` or as `optional:`. Put
`#[RequiresOptionalDomain]` on each class that needs an optional one. See
[The domains yours stands on](domain-class.md#the-domains-yours-stands-on).

## Use another domain

The front door of a domain is its folder `src/Contracts`. The class that ends in `Api` is the way in. Ask for it in your
constructor.

**`src/Listeners/CreateBoxLabelOfTask.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\BoxLabels\Commands\CreateBoxLabel\CreateBoxLabelCommand;
use Domain\BoxLabels\Data\CreateBoxLabelData;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskEnded;
use Domain\Tasks\TasksDomain;

/**
 * Creates a label with the title of each task that is completed.
 */
#[RequiresOptionalDomain(TasksDomain::class)]
final readonly class CreateBoxLabelOfTask
{
    public function __construct(private TasksApi $tasks, private CommandBus $commands) {}

    public function handle(TaskEnded $ended): void
    {
        if ($ended->status->isNot(TaskStatus::Completed)) {
            return;
        }

        foreach ($this->tasks->findById($ended->taskId) as $task) {
            $this->commands->dispatch(new CreateBoxLabelCommand(CreateBoxLabelData::new($task->title)));
        }
    }
}
```

Most Apis have the same four methods:

| Method | What it gives |
|---|---|
| `findById($id)` | the record in an `Option`: a box that holds it, or nothing |
| `findOrFailById($id)` | the record, or "not found" |
| `findManyById($ids)` | those records, by their id |
| `findMany($filters)` | the records that fit, such as `TaskFilters::all()->limit(20)` |

You get a record to read, such as a `TaskContract`, and never the model. Some Apis can do something too:
`InboxesApi::send()` writes a message in a chat, and `ChatApi::dock()` keeps a record in sight above its message field.

**An `Option`** is what the journal uses in place of `null`. A `foreach` over it runs once, or not at all, as above.
Other ways: `->map(…)`, `->getOrElse('…')` and `->isDefined()`.

There are domains without an Api, such as Rules. Then nothing of it is meant for others, except its events.

## Add to another domain

Some domains leave a place open. They name an interface, and show or ask every class that has it. You write such a class,
and name it in `extensions:` of your domain class.

You saw two already: the [item in a menu](pages.md#an-item-in-a-menu) and the
[part of the overview](agents.md#the-overview). [The list of all contracts](reference.md#contracts-you-can-add-to) has
the others.

This one belongs to Tasks. It holds a task back as long as there is something to print:

```php
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Tasks\Contracts\TaskStartGuard;
use Domain\Tasks\TasksDomain;

/**
 * Holds every task back while there are labels to print.
 */
#[RequiresOptionalDomain(TasksDomain::class)]
final readonly class PrintLabelsFirst implements TaskStartGuard
{
    public function __construct(private BoxLabelsApi $labels) {}

    #[Override]
    public function holdOf(string $taskId): Option
    {
        if ($this->labels->openCount() === 0) {
            return None::create();
        }

        return new Some(__('box_labels.print_first'));
    }
}
```

## Let others use yours

You need this only when another extension wants to use yours. Offer little: what you offer, you have to keep.

The front door is an interface, with the class behind it:

**`src/Contracts/BoxLabelsApi.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Contracts;

use App\Engine\Domains\Contracts\DomainApi;
use Domain\BoxLabels;
use Domain\BoxLabels\Resources\BoxLabelResource;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The labels, as other domains reach them.
 */
#[Scoped]
#[Bind(BoxLabels\BoxLabelsApi::class)]
interface BoxLabelsApi extends DomainApi
{
    /**
     * How many labels still have to be printed.
     */
    public function openCount(): int;

    /**
     * Makes a label for what is in the box.
     */
    public function create(string $title): BoxLabelResource;
}
```

**`src/BoxLabelsApi.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\BoxLabels\Commands\CreateBoxLabel\CreateBoxLabelCommand;
use Domain\BoxLabels\Data\CreateBoxLabelData;
use Domain\BoxLabels\Enums\BoxLabelStatus;
use Domain\BoxLabels\Models\BoxLabel;
use Domain\BoxLabels\Resources\BoxLabelResource;
use Override;

/**
 * Reads and makes labels for other domains.
 */
final readonly class BoxLabelsApi implements Contracts\BoxLabelsApi
{
    public function __construct(private CommandBus $commands) {}

    #[Override]
    public function openCount(): int
    {
        return BoxLabel::query()->withStatuses(BoxLabelStatus::Open)->count();
    }

    #[Override]
    public function create(string $title): BoxLabelResource
    {
        return $this->commands->dispatch(new CreateBoxLabelCommand(CreateBoxLabelData::new($title)));
    }
}
```

`#[Bind]` tells the journal which class to give, and `#[Scoped]` has a request make it once, however many classes use it.
So keep nothing in it of who asks. A change goes through your command, so the same rules hold for everybody.
What comes out is a resource, never a model.

Your events are a part of the front door too: anybody can listen to them. Leave a property of an event as it is once
others use it.

## Let others add to yours

Make an interface, and ask every class that has it:

**`src/Contracts/BoxLabelGuard.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Contracts;

use App\Engine\Options\Option;

/**
 * What another domain adds that can hold a new label back.
 */
interface BoxLabelGuard
{
    /**
     * Why no label can be made for this now; none when it can.
     *
     * @return Option<string>
     */
    public function refusalOf(string $title): Option;
}
```

**`src/Commands/CreateBoxLabel/CreateBoxLabelHandler.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Commands\CreateBoxLabel;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Contracts\Journal;
use Domain\BoxLabels\Contracts\BoxLabelGuard;
use Domain\BoxLabels\Data\CreateBoxLabelData;
use Domain\BoxLabels\Exceptions\BoxLabelRefused;
use Domain\BoxLabels\Models\BoxLabel;

#[Handles(CreateBoxLabelCommand::class)]
final readonly class CreateBoxLabelHandler extends CommandHandler
{
    public function __construct(private Journal $journal) {}

    /**
     * Creates the label, unless another domain holds it back.
     */
    public function handle(Actor $actor, CreateBoxLabelData $data): BoxLabel
    {
        foreach ($this->journal->extensions()->implementing(BoxLabelGuard::class)->make() as $guard) {
            foreach ($guard->refusalOf($data->title) as $reason) {
                throw BoxLabelRefused::heldBack($reason);
            }
        }

        return BoxLabel::create($actor, $data);
    }
}
```

`Journal::extensions()` holds what every running domain named in `extensions:`. `implementing()` keeps the classes with
your interface, and `make()` makes them.

An extension that wants to add to yours requires your package in its own `composer.json`, and your domain in
`dependencies()`. Both then stand in `config/journal.php` of the copy that uses them.
