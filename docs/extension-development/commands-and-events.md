# Commands and events

Every change in the journal goes the same way:

```text The way of a change
a form, a tool, a job  ──▶  command  ──▶  handler  ──▶  model  ──▶  event  ──▶  listeners, open pages
                            what to do    who does it   the change   what happened
```

So a change works the same for a user and for an agent, and others can follow what happens without your code knowing them.

## A command

A command is one thing somebody asks for. It holds values and does nothing.

**`src/Commands/UpdateBoxLabel/UpdateBoxLabelCommand.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Commands\UpdateBoxLabel;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\BoxLabels\Data\UpdateBoxLabelData;
use Domain\BoxLabels\Models\BoxLabel;
use Domain\BoxLabels\Resources\BoxLabelResource;

/**
 * Changes a label.
 *
 * @extends Command<BoxLabelResource>
 */
#[PageCommand]
#[Policy(BoxLabel::class, Authorize::Update)]
final readonly class UpdateBoxLabelCommand extends Command
{
    public function __construct(
        #[Target(BoxLabel::class)]
        public string $labelId,
        public UpdateBoxLabelData $data,
    ) {}
}
```

- `#[Target(BoxLabel::class)]` says that this id is a record. The journal finds it and gives it to the handler. A record
  that is not there is "not found".
- `#[PageCommand]` lets a button and a form run it. Without that mark a page answers "not found".
- `#[Policy(BoxLabel::class, Authorize::Update)]` says who may: see
  [Who may change it](records.md#who-may-change-it).
- **Two commands can meet on the same record.** The journal then does the later one again, so let a handler do nothing
  outside the database. Write a file or call a service in a [listener](#a-listener) instead.
- `@extends Command<BoxLabelResource>` says what comes back, so PHPStan knows it.

Does the handler need to know who asks? Let the command implement `AuthenticatedCommand` and use the trait
`HasAuthenticatedActor`, as `CreateBoxLabelCommand` does in [Your first extension](first-extension.md). The journal fills
in who is signed in. Nobody can pretend to be somebody else.

## Its data

What a person fills in stands in a data class. The attributes are the rules of Laravel's validation.

**`src/Data/UpdateBoxLabelData.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Domain\BoxLabels\Enums\BoxLabelStatus;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Optional;

/**
 * The changes to a label; what is left out stays.
 */
final class UpdateBoxLabelData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(200)]
        public readonly string|Optional $title = new Optional(),
        #[Trimmed]
        #[Present, Max(2000)]
        public readonly string|Optional $note = new Optional(),
        public readonly BoxLabelStatus|Optional $status = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string|Optional $title = new Optional(),
        string|Optional $note = new Optional(),
        BoxLabelStatus|Optional $status = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
```

- `Optional` means "not given": that value stays as it is.
- **`#[Present]` lets a user empty the field.** An empty text then counts as given, and the note is gone. Without it an
  empty field counts as left out, and the old note stays.
- `#[Trimmed]` takes the spaces off both ends.
- `new()` checks the rules, for code and tests that make the data themselves. A form or a tool fills the data for you, and
  a wrong value shows beside its field. The values are checked as they were given, so before `#[Trimmed]`, and then once
  more as they became.

**What a new record may do without is an `Option`.** It is none when nobody fills it in:

**`src/Data/CreateBoxLabelData.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new label is made with.
 */
final class CreateBoxLabelData extends CommandData
{
    /**
     * @param  string  $title
     * @param  Option<string>  $note
     */
    public function __construct(
        #[Trimmed]
        #[Max(200)]
        public readonly string $title,
        #[Trimmed]
        #[Max(2000)]
        public readonly Option $note,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $title
     * @param  string|Option<string>|null  $note
     * @return static
     */
    public static function new(string $title, string|Option|null $note = null): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
```

## Its handler

**`src/Commands/UpdateBoxLabel/UpdateBoxLabelHandler.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Commands\UpdateBoxLabel;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\BoxLabels\Data\UpdateBoxLabelData;
use Domain\BoxLabels\Models\BoxLabel;

#[Handles(UpdateBoxLabelCommand::class)]
final readonly class UpdateBoxLabelHandler extends CommandHandler
{
    /**
     * Changes the label.
     */
    public function handle(BoxLabel $label, UpdateBoxLabelData $data): BoxLabel
    {
        $label->updateWith($data);

        return $label;
    }
}
```

The handler stands beside its command and has the same name with `Handler` at the end. That is how it is found.

`handle()` gets what it asks for:

| Parameter | What it gets | Found by |
|---|---|---|
| `BoxLabel $label` | the record of `$labelId` in the command | its **name**: the name of the property without `Id` |
| `Actor $actor` | who asks, for an `AuthenticatedCommand` | its **name**, `$actor` |
| `UpdateBoxLabelData $data` | the data of the command | its type |
| `UpdateBoxLabelCommand $command` | the command itself | its type |

Other services, such as `Settings`, go in its constructor.

A handler is short: it calls the model. A record it gives back reaches the caller as its resource.

## Delete a record

The model deletes itself, and says so. The command only asks for it.

**`src/Commands/DeleteBoxLabel/DeleteBoxLabelCommand.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Commands\DeleteBoxLabel;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\BoxLabels\Models\BoxLabel;

/**
 * Deletes a label.
 *
 * @extends Command<null>
 */
#[PageCommand(outcome: PageOutcome::List)]
#[Policy(BoxLabel::class, Authorize::Delete)]
final readonly class DeleteBoxLabelCommand extends Command
{
    public function __construct(
        #[Target(BoxLabel::class)]
        public string $labelId,
    ) {}
}
```

**`src/Commands/DeleteBoxLabel/DeleteBoxLabelHandler.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Commands\DeleteBoxLabel;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\BoxLabels\Models\BoxLabel;

#[Handles(DeleteBoxLabelCommand::class)]
final readonly class DeleteBoxLabelHandler extends CommandHandler
{
    /**
     * Deletes the label.
     */
    public function handle(BoxLabel $label): void
    {
        $label->delete();
    }
}
```

**`src/Events/BoxLabelDeleted.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Events;

/**
 * A label was deleted.
 */
final readonly class BoxLabelDeleted implements BoxLabelEvent
{
    public function __construct(public string $labelId) {}
}
```

`PageOutcome::List` takes the user back to the list, as the page of the record is gone.

## Send a command

Ask for the bus in the constructor of your class:

```php
use App\Engine\Bus\Contracts\CommandBus;

public function __construct(private CommandBus $commands) {}

$label = $this->commands->dispatch(new CreateBoxLabelCommand(CreateBoxLabelData::new('Winter coats')));
```

Forms, menu items and tools do this for you: they name the command.

You cannot send a command from inside a handler: the journal refuses it. Let a listener do the next step. When two changes
must succeed or fail together, put `#[Atomic]` on the command. Its handler may then send others, and all of them are one
transaction.

## An event

An event says what happened, in the past tense. It carries ids, not records.

**`src/Events/BoxLabelEvent.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a label.
 */
interface BoxLabelEvent extends BusMessage
{
    /**
     * The id of the label.
     */
    public string $labelId { get; }
}
```

**`src/Events/BoxLabelUpdated.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Events;

/**
 * A label was changed.
 */
readonly class BoxLabelUpdated implements BoxLabelEvent
{
    public function __construct(public string $labelId, public string $actorId) {}
}
```

It is not `final`, as an event for a part of the label extends it, and it names whose label it is, for [states](states.md).

The interface is the group: everything that can happen to a label. Name the group in `#[ReloadSignal]` on the model, and
every open page with labels on it follows all of them.

Only the model raises events, with `$this->raise()`. They go out after the change is saved, so a listener always finds the
new values. When the command fails, no event goes out.

## A listener

A listener reacts to an event, of your own domain or of another one. This one makes a label of each task that is done:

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

    /**
     * Creates a label when a task is completed.
     */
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

Name it in the domain class, under the event it handles:

```php
#[Override]
public function listeners(): array
{
    return [
        TaskEnded::class => [CreateBoxLabelOfTask::class],
    ];
}
```

- `TasksDomain` stands under `optional` in `dependencies()`, and `#[RequiresOptionalDomain]` marks the listener. While
  Tasks is off, nobody calls it.
- `TasksApi` is how you read a task: see [Work with other domains](other-domains.md).
- A listener that only draws something, such as a mark in a chat, gets `#[DisplayOnly]`. When it fails, the rest goes on.
- Slow work, such as a call to another server, implements Laravel's `ShouldQueue`. Then nobody waits for it.

Which events are there? Look in the `Events` folder of a domain, such as `domain/Tasks/src/Events` or
`domain/Core/Inboxes/src/Events`.

## Work by the clock

**`src/Jobs/SendOutPrintedLabel.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Settings\Contracts\Settings;
use Domain\BoxLabels\BoxLabelsDomain;
use Domain\BoxLabels\Commands\UpdateBoxLabel\UpdateBoxLabelCommand;
use Domain\BoxLabels\Data\UpdateBoxLabelData;
use Domain\BoxLabels\Enums\BoxLabelStatus;
use Domain\BoxLabels\Models\BoxLabel;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Marks the labels as gone that were printed longer ago than the setting says.
 */
#[RunEvery(30)]
final class SendOutPrintedLabel implements BusMessage, ShouldQueue
{
    /**
     * The most labels of one round; the rest follow in the next.
     */
    private const int MOST = 100;

    /**
     * Marks the old printed labels as gone.
     */
    public function handle(CommandBus $commands, Settings $settings): void
    {
        $before = now()->subDays($settings->numberOf(BoxLabelsDomain::DAYS_UNTIL_GONE));

        $labels = BoxLabel::query()
            ->withStatuses(BoxLabelStatus::Printed)
            ->changedBefore($before)
            ->oldest('number')
            ->limit(self::MOST)
            ->get();

        foreach ($labels as $label) {
            $data = UpdateBoxLabelData::new(status: BoxLabelStatus::Gone);

            $commands->dispatch(new UpdateBoxLabelCommand($label->id, $data));
        }
    }
}
```

Name the job under `extensions` in `#[Registers]`. The number is in minutes, from 1 to 59; 60 runs it each hour and 1440 once a
day, at the first full hour after a day has passed. The journal does not run it while your domain is off.

Take a limited number each round, and let the next round do the rest. Then the job also copes with a journal that was off
for a week.

## More for a command

| Attribute | What it does |
|---|---|
| `#[Child(LabelLine::class)]` on an id | finds a record inside the target, such as one line of the label: [Records inside a record](records.md#records-inside-a-record) |
| `#[Atomic]` | its handler may send other commands, in one transaction |
| `#[InternalCommand]` | no form and no tool can call it; only code does |
| `#[DisplayOnly]` | it only draws something, such as a mark: when it fails, the work goes on, and it is not tried again |

All of them stand in `App\Engine\Bus\Attributes`.

## Which record a command is about

A button or a form on a record sends the id of that record, and the journal fills in the id marked with `#[Target]`. Two
more ways:

- **The user chooses the record in the form.** Give the form a field with the short name of the target, so `label` for
  `$labelId`, and make its address with `ReaderActionAddress::withoutRecord()`. What the user chose then is the target.
- **The record is not the target**, such as the project a label is for. Make it a value of the data. Your handler looks
  it up, and refuses what is not there.
