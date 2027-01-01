# Testing

The tests of an extension stand in its own `tests` folder and run inside a copy of the journal. They get everything the
journal's own tests have: a fresh database for each test, a signed-in user, the command bus, and a request to every
page. You write them with [PHPUnit](https://phpunit.de).

## Run them

Once, make the database the tests use. Your own journal keeps its data.

```sh
sh tests/bin/prepare-hook-test-database.sh
```

Then, after `composer reinstall` copied your last changes:

```sh
docker compose exec app vendor/bin/phpunit vendor/acme/box-labels/tests
```

One file, or one test:

```sh
docker compose exec app vendor/bin/phpunit vendor/acme/box-labels/tests/CreateBoxLabelTest.php
docker compose exec app vendor/bin/phpunit vendor/acme/box-labels/tests --filter=without_a_title
```

Two rules of PHPUnit are easy to miss: a test class ends in `Test`, and its file has the same name.

## Test a command

Extend `Tests\Support\EngineTestCase`. The attribute above the class names what it tests.

**`tests/CreateBoxLabelTest.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Tests;

use Domain\BoxLabels\Commands\CreateBoxLabel\CreateBoxLabelCommand;
use Domain\BoxLabels\Data\CreateBoxLabelData;
use Domain\BoxLabels\Events\BoxLabelCreated;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateBoxLabelCommand::class)]
final class CreateBoxLabelTest extends EngineTestCase
{
    public function test_a_label_belongs_to_who_made_it(): void
    {
        $actor = $this->actor();
        $this->recordEvents();

        $label = $this->dispatch(new CreateBoxLabelCommand(CreateBoxLabelData::new('  Winter coats ')));

        $this->assertSame('Winter coats', $label->title);
        $this->assertSame($actor->actorId(), $label->actorId);
        $this->journal->assertRaised(BoxLabelCreated::class, fn (BoxLabelCreated $event) => $event->labelId === $label->id);
    }

    public function test_a_label_without_a_title_is_refused(): void
    {
        $this->actor();

        $this->assertThrows(
            fn () => $this->dispatch(new CreateBoxLabelCommand(CreateBoxLabelData::new(' '))),
            ValidationException::class,
        );

        $this->assertDatabaseCount('box_labels', 0);
    }
}
```

### How many queries a tool sends

A call of a tool may send 60 queries, and the same one 4 times: more mostly means that it reads its records one at a
time. The test of the tool holds it, and names each place that asked. A tool that really needs more, such as one that
starts an agent, says so itself:

```php
use App\Mcp\Attributes\MostQueries;

#[MostQueries(79, 'it starts an agent with its inbox and its first run', alike: 5)]
```

Look for the double reads first. The number may only go down afterwards.

## Test that one thing leads to another

Give the journal the steps in order and say what holds at the end. Each step runs for real, with all it sets off, before
the next one. Queued work runs at once in a test. An agent a step makes exists and says nothing.

```php
$this->journal->dispatched([
    'made' => new CreateBoxLabelCommand(CreateBoxLabelData::new('Winter coats')),
    'renamed' => fn (array $steps) => new UpdateBoxLabelCommand($steps['made']->id, UpdateBoxLabelData::new('Coats')),
], function (BoxLabelAssertableJournal $journal): void {
    $journal->assertBoxWasLabelled('Coats')->assertRaised(BoxLabelUpdated::class, times: 1);
});
```

A step is a command, an event or a closure. The closure gets what the steps before it gave, by their names.

| Step | What happens |
|---|---|
| `new UpdateBoxLabelCommand(…)` | the command runs, as a request would run it |
| `new BoxLabelUpdated(…)` | the event is sent as the journal sends its own |
| `new ActingAs($agent, $step)` | somebody else takes the step |
| `new Refused($step, SomeException::class)` | the step must be refused, and raise nothing |
| `Passes::minutes(5)` | time passes, also in `seconds()` and `days()` |
| `TurnEnds::of($agent)` | the agent ends its turn |

Let a record of the journal really change, by its command or Api. Give a bare event only for your own subjects, or for
what only listens: a bare event about a task does not change the task.

`always()` holds after every step, and sees only what that step raised:

```php
$this->journal
    ->always(fn (AssertableJournal $journal) => $journal->assertRaised(TaskDeleted::class, times: 0))
    ->dispatched([…], function (BoxLabelAssertableJournal $journal): void { … });
```

The type of a closure's parameter chooses the class. `AssertableJournal` asks what was raised, in which order and whether
anything else was. A class of your own extends it and adds what is true for your subject. Keep it in your `tests` folder,
and name that folder under `autoload` in your `composer.json`, as `"Domain\\BoxLabels\\Tests\\": "tests/"`.

```php
use Tests\Support\Journal\AssertableJournal;

final class BoxLabelAssertableJournal extends AssertableJournal
{
    public function assertBoxWasLabelled(string $title): self
    {
        Assert::assertSame($title, BoxLabel::query()->sole()->title);

        return $this;
    }
}
```

The journal's own rules for this stand under “Testing events” in the
[development guide](../../.ai/guidelines/developing-the-journal.md).

A test is named after the one class it tests. A story that plays a whole ticket has none: put it in a `Stories` folder of your tests
and mark it with `#[Story('what it plays, in a few words')]` in place of `#[TestSubject]`. Made-up turns reach no
container.

The journal has `TaskAssertableJournal`, `PlanAssertableJournal`, `QuestionAssertableJournal`, `AgentAssertableJournal` and
`InboxAssertableJournal`, each in the `tests/Support` folder of its domain.

## Play a real run again

Something goes wrong in your development journal, and you cannot see where? Record it, and play it again as a test.

1. Start the recording, and do in the journal what goes wrong:

   ```sh
   docker compose exec app php artisan journal:record-events --minutes=10
   ```

   It restarts the workers and the app at its start and its end, as each program looks for a recording only when it
   starts. The minutes begin once all of them record, which it says; do nothing before. A turn of an agent that ran
   already is not in it. Ctrl+C ends it earlier. It works only in a journal in development.

   At the end it starts no new chain and waits up to ten seconds for those that run. One that still runs then, or that
   queued a job for much later, is cut off: it is named on the screen and in the last line of the file.
2. It ends with the command that copies the file to your folder. Move it to your `tests` folder.
3. Play it:

```php
public function test_a_label_is_printed_once(): void
{
    $actor = $this->actor();
    $run = RecordedRun::fromFile(__DIR__.'/printed-twice.jsonl');

    $this->journal->replayed($run->with([$run->actorIds()[0] => $actor->actorId()]));
}
```

**The file holds private texts**, such as messages and what agents do. Look through it before you commit it, and never
share one of a journal others use. Passwords and keys marked with `#[SensitiveParameter]` are left out, and a step that
held one cannot be played.

Each line is a command, an event or a refusal: its number, its time, its class, its values, who acted, and as `cause` the
number of the line it came from. A line without a cause is a step from outside: of a user, a tool or a hook of an agent, or
the clock. A line of the type `done_again` names a command that met another one: how many `tries` it took, and the lines
of the tries that were undone, which `replayed()` leaves out.

`replayed()` takes those steps one after another, each as who took it, and lets the time between them pass at once. Then it
compares what each step led to with the recording, and names each chain that is missing or new:

```text
Line 3, not raised now: UpdateTaskCommand {…} > TaskEnded {…} > … > CreateTestNoteCommand {…} > NoteCreated {…}
```

It compares classes, switches, choices such as a status, and how many items a list has. Ids, times, texts and numbers
differ each time, so it leaves them out. A step that was cut off may lead to
more than in the recording. A second argument asserts more, as with `dispatched()`.

| You need | Do |
|---|---|
| a record from before the recording, such as the user or a task | make it in your test, and name it: `$run->with(['01J…' => $task->id])` |
| who took the steps | `$run->actorIds()`, the first first |
| the dates in the steps to be right | `$this->travelTo($run->startedAt())` before you make anything |
| to compare only your own commands and events | `$this->journal->replayed($run, compared: ['Domain\\BoxLabels\\'])`: beginnings of class names, each of which must be in the recording |
| the steps themselves | `$run->steps()` |

A record a step makes gets a new id, and the steps after it use that one by themselves. Broadcasts to the page and plain
Laravel events are not recorded.

## Test a page

`get()` asks for the page as the browser does. You check the values the page sends, not the HTML.

**`tests/BoxLabelsIndexPageTest.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Tests;

use App\Http\Actions\ReaderActionAddress;
use Domain\BoxLabels\Commands\CreateBoxLabel\CreateBoxLabelCommand;
use Domain\BoxLabels\Http\Pages\BoxLabelsIndexPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BoxLabelsIndexPage::class)]
final class BoxLabelsIndexPageTest extends EngineTestCase
{
    public function test_a_label_made_with_the_form_shows_on_the_page(): void
    {
        $this->actor();

        $this->post(ReaderActionAddress::withoutRecord(CreateBoxLabelCommand::class), ['title' => 'Winter coats'])
            ->assertSessionHasNoErrors();

        $this->get('/box-labels')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Labels')
            ->has('results.items', 1)
            ->where('results.items.0.label', 'Winter coats'));
    }
}
```

`ReaderActionAddress::withoutRecord()` gives the address a form sends to. So this test takes the same way as a user who
fills in the dialog.

Do you not see which values a page sends? Print them: `$this->get('/box-labels')->inertiaProps()` gives them as an array.

## Test that it can be switched off

**`tests/BoxLabelsDomainTest.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Tests;

use App\Engine\Bus\CommandBus;
use App\Engine\Domains\DomainRegistry;
use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\DomainSwitches\Jobs\ReloadServer;
use Domain\BoxLabels\BoxLabelsDomain;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BoxLabelsDomain::class)]
final class BoxLabelsDomainTest extends EngineTestCase
{
    public function test_the_domain_stops_when_it_is_switched_off(): void
    {
        $this->actor();

        $this->assertTrue($this->app->make(DomainRegistry::class)->runs(BoxLabelsDomain::class));

        // A switch reloads the server, which a test has not.
        Bus::fake([ReloadServer::class]);
        $this->app->forgetInstance(CommandBus::class);

        $this->dispatch(new UpdateDomainSwitchCommand('box-labels', UpdateDomainSwitchData::new(false)));
        $this->restartDomains();

        $this->assertFalse($this->app->make(DomainRegistry::class)->runs(BoxLabelsDomain::class));
    }
}
```

## Records of other domains in a test

Your tests run with every domain of the journal on. To make what you need there, use the helpers of the journal's own
tests. They are traits in `tests/Support` of each domain:

| You need | Use |
|---|---|
| an agent | `Domain\Core\Agents\Tests\Support\SeedsAccounts`: `$this->agentActor()` |
| a chat of the user with that agent | `Domain\Core\Inboxes\Tests\Support\SeedsInbox`: `$this->openInbox('Shop', [$agent])` |
| an account agents run on | `Domain\Core\Agents\Tests\Support\SeedsAccounts`: `$this->codexAccount('Work')` |
| a plan with phases and tasks | `Domain\Plans\Tests\Support\SeedsPlans`: `$this->plan()`, `phaseOf($plan)`, `taskIn($phase)` |
| a project | `Domain\Projects\Tests\Support\SeedsProjects`: `$this->project()` |
| a profile | `Domain\Profiles\Tests\Support\SeedsProfiles`: `$this->profile(['model' => 'haiku'])` |

**Hold back what would really start.** A message or a notice to an agent starts a turn of it. Name the job in your test,
and it stays in the queue:

```php
Queue::fake([
    Domain\Core\Agents\Jobs\StartWithNotice::class,
    Domain\Core\Agents\Jobs\ReplyToMessage::class,
]);
```

## What the base class gives you
| Method | What it does |
|---|---|
| `$this->actor()` | makes a user, signs them in, and gives them back |
| `$this->newActor()` | makes a user who is not signed in, such as a stranger |
| `$this->asActor($actor, fn () => …)` | does the work as another actor, such as an agent |
| `$this->dispatch($command)` | runs a command and gives back its answer |
| `$this->recordEvents()` | keeps the events from now on, without their listeners; call it before what raises them |
| `$this->journal->assertRaised(Event::class, fn ($event) => …)` | the event was raised, and it matches |
| `$this->journal->assertRaised(Event::class, times: 0)` | it was not |
| `$this->domain(SomeApi::class)` | the front door of another domain, to make a record there |
| `$this->restartDomains()` | reads the list of domains again, after you switched one |

A test runs with exception handling off, so you see the real error. To check a "not found" page, switch it on first:

```php
$this->withExceptionHandling();
$this->get('/box-labels/unknown')->assertNotFound();
```

`#[TestSubject(…::class)]` in `Tests\Support\Attributes` names the one class a test class tests. A subject has one test
class, so a second one with the same subject stops the tests before they start. A script goes by its path.

## Test the whole extension

One command checks all of your extension. You write nothing for it. Give it the folder of your package, from the
folder of your development journal:

```sh
docker compose exec app composer test:extension -- packages/box-labels
```

With the script in your `composer.json` of [your first extension](first-extension.md), `composer test:extension` in
your package's folder does the same, wherever PHP and the journal are.

`test:extension` takes the **folder** of the package. `extension:check` and `extension:generate` below take its **name**,
`acme/box-labels`.

Its code rules ask two things of you that the short files on these pages leave out:

- **A test for each command, page, listener, state and tool**, named with `#[TestSubject]`.
- **The journal's layout**: sections, doc comments, arrays. Let the writers do it, after `composer extension:generate`, a
  few at a time: `php tools/refactor model-sections state-sections --package=acme/box-labels --apply`. The writers are
  `compare-enums`, `value-from`, `parameter-tags`, `doc-blocks`, `model-sections`, `state-sections`, `section-dividers`,
  `component-sections`, `statement-spacing`, `attribute-order`, `array-lines` and `returned-calls`. Then
  `docker compose exec app vendor/bin/pint packages/box-labels` orders your imports.

It runs these parts, all of them also after one fails, and ends with each fault once and where it happened:

| Part | What it does |
|---|---|
| Code rules and types | what `extension:check` does, the journal's architecture rules included |
| Pages | opens each of your pages as the owner, a second user and an agent, in an empty and a full journal |
| Page switches and reloads | switches between your pages and makes each event they listen for happen |
| Actions, changes and tools | runs each of your commands, addresses and tools with every input their rules give |
| Components and menus | opens your dialogs, cards and menus, and runs your frontend tests |
| The extension's own tests | your PHPUnit files |

Only what is yours is walked. The full journal holds what your own commands make from their rules, and 600 copies of
your records, so a list without a limit fails. What it could not reach, such as a record no command makes by itself,
is listed as `Not reached`.

The full journal is made once, and every test starts from it as it was made: what a command or tool changes is taken back.
While it is made, a command that deletes a record, or changes the one it runs on, is taken back too, so your records stay
for the others. The walk downloads nothing and reads no shell command: both get a made-up answer, so a job of yours that
downloads runs without the file you expect.

Make a record it cannot reach in a class in your `tests` folder; it is found by itself:

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Tests;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\BoxLabels\Commands\CreateBoxLabel\CreateBoxLabelCommand;
use Domain\BoxLabels\Commands\UpdateBoxLabel\UpdateBoxLabelCommand;
use Domain\BoxLabels\Data\CreateBoxLabelData;
use Domain\BoxLabels\Data\UpdateBoxLabelData;
use Domain\BoxLabels\Enums\BoxLabelStatus;
use Illuminate\Contracts\Foundation\Application;
use Tests\Support\Extensions\SeedsExtensionRecords;

final class SeedsGoneLabel implements SeedsExtensionRecords
{
    public function seed(Application $app): array
    {
        // Runs while the owner of the journal acts.
        $commands = $app->make(CommandBus::class);
        $label = $commands->dispatch(new CreateBoxLabelCommand(CreateBoxLabelData::new('Old tools')));
        $gone = UpdateBoxLabelData::new(status: BoxLabelStatus::Gone);

        $commands->dispatch(new UpdateBoxLabelCommand($label->id, $gone));

        // A value for each part of an address the walk cannot fill by itself.
        return [];
    }
}
```

Do the rules of a command or an address not make a valid input, such as for an approval? The same class gives it. The key
is `input:` with the short name of the command, or `input:POST ` with the address, and the value is the input as JSON:

```php
return [
    'test-notes/chats/{chat}' => $chat->id,
    'input:ForbidNotesReadingCommand' => json_encode(['approval' => $approval], JSON_THROW_ON_ERROR),
    'input:POST test-notes/roles' => json_encode(['name' => 'Editor'], JSON_THROW_ON_ERROR),
];
```

[`SeedsNotesCall`](../../tests/Fixtures/Packages/test-extension/tests/SeedsNotesCall.php) does this for a chat, its
agent, a plan and an approval. An event only the journal raises stays listed as `Not reached`: that is fine.

`extension:check` below is the quick first part of it.

## Check only what you changed

The whole run takes long. While you work, add `--affected`:

```sh
docker compose exec app composer test:extension -- packages/box-labels --affected
docker compose exec app composer test:extension -- packages/box-labels --affected --since=main
```

It takes the changed files from your package's own Git: what differs from the last commit, new and removed files
included. With `--since` it starts from that commit instead. A package without Git says so: run `git init` in it and
commit once.

It then runs:

- your tests nearest the change, 50 at most, picked the way the journal picks its own;
- for a changed file under `replaces/`, the journal's screen tests of the file you replace, with yours in its place;
- the code rules and types on the changed files alone, and the tables when a migration changed.

It walks no pages, commands or tools. Run it without `--affected` before you publish.

A test that ran out of its time is listed apart from one that failed, with the part it was in:

```text
Ran out of time · Domain\BoxLabels\Tests\CreateBoxLabelTest::test_a_label_is_made · in setup
```

On a slow machine you can add `--without-time-limit`, with or without `--affected`. Its result says that it proves
nothing for a merge.

## Check one extension

From the development copy, run the checker with your Composer package name. It uses the working copy in
`packages/` when it finds your package there. It can also check a package that Composer installed from a repository.

```sh
docker compose exec app composer extension:check -- acme/box-labels
docker compose exec app composer extension:check -- acme/box-labels --changed
```

The first command checks the package's PHP layout, tables, PHP types, architecture rules, screen types, frontend
tests and PHP tests. It lists the result of each step at the end, with the number of files the architecture rules judged and
counts for rules that reported a finding. `--changed` limits the inputs to files changed since the Git checkout's
last commit, including untracked files. Use the full command before publishing.

The tables step runs your migrations on the test database and refuses what an [install](records.md#the-table) would
refuse: a table, column or index that doesn't carry your extension's name. Each line names the migration file and the
line.

The checker uses the journal's rules and your domain's `dependencies()`. Rules that compare your code with the
journal's read the journal's own files once and keep what they found for a day, so the first run takes a few minutes
and shows how far it is. To run one rule again while you repair a finding, name it: `--rule=EndpointRequestValidator`.
It lists each rule it leaves out, with the reason. A rule that judges only the journal's own folders finds nothing to
judge in a package.

The screen types step fails only on errors in your own files. It counts errors in the journal's files apart; renew the
journal's generated types with `composer generated` when you see that count.
Consumers in other repositories are invisible to the check, so the journal's dead-code rule cannot tell whether an
export of your package is used. Keep your package's published migrations in its own history. The journal's shipped
migration list covers the migrations it publishes.

If your package keeps every row of a model, put its class name and the reason in `extra.journal.retained-models`
in the package's `composer.json`. In `extra.journal.owned-words`, give a term your package defines and the reason it
uses that term. The naming rule applies that declaration only to the package and still checks verbs and prose. The
rule that calls whoever uses the journal the user reads it too: with "person" and its reason you write that word freely.
The words in the names of your domains, models and tables need no declaration: your names and comments may use them,
also where the journal refuses them. With a domain `Tickets` you write "ticket" freely in your package.
Give scripts in `bin/` a `main` function and call it with `main "$@"`.

In a separate test container, use `DB_CONNECTION=pgsql` and the test database you prepared for that container.

When a finding names a refactor, give the tool your package. Adding `--apply` writes the change. Omit it to see the diff.

```sh
docker compose exec app php tools/refactor parameter-tags --package=acme/box-labels
docker compose exec app php tools/refactor parameter-tags --package=acme/box-labels --apply
```

To write the package's relation APIs, data builders, resource shapes, language files, model property docs and screen
types, run the generator. Apply the package's migrations in development first so the model command sees its tables.

```sh
docker compose exec app composer extension:generate -- acme/box-labels
```

The screen types go in the extension's module under `@generated/types`. The check generates that module when needed.
The journal's
[development guide](../../.ai/guidelines/developing-the-journal.md) explains the rules.

## Move and rename

Never move or rename by hand: the journal's tools change every place at once and nothing outside your folder. Without
`--apply` they only show what they would change. Give `--package=acme/box-labels`, or `--package-folder=<path>` for a
folder of your own beside the journal.

Move classes to a namespace your extension does not have yet, and say in which folder it stands:

```sh
docker compose exec app php tools/refactor move-classes 'Domain\BoxLabels\Printing\*' 'Domain\Printing\*' \
    '--folder=Domain\Printing\=printing/' --package=acme/box-labels
```

`move-text-keys`, `move-frontend` and `replace-path` move texts, Vue and TypeScript files, and paths the same way:

```sh
docker compose exec app php tools/refactor move-text-keys 'box_labels.print.*:printing.print.*' --package=acme/box-labels
```

With `.*`, `move-text-keys` also moves the start of a key the code fills in, such as `"box_labels.print.{$state}"`, and
lists a filled-in key it cannot judge. The first text of a domain makes its file in that domain's `lang/`.
`move-classes` also points the imports of `@generated/types/<domain>` in your Vue files at the module of the new domain.

Give the whole extension another name, with its classes, texts, tables, routes, icons, tools and file names:

```sh
docker compose exec app php tools/refactor rename-extension acme/box-labels acme/box-organization \
    --package-folder=/path/to/box-labels
```

It lists what it saw and left, such as a short form, a text of a test or a name of a method. Read that list and rename
those yourself. Your migrations stay as journals ran them, and a new one renames the tables. It lists apart the record
types and settings that rows of a journal still hold by their old name. Was the extension never installed anywhere?
Add `--never-installed`, and your migrations get the new names themselves.

## Look at it

A test does not see what a user sees. Open the page in your journal, try the action, and look at it in a narrow window
and in the dark theme too.

### Made-up agents to look at

A page about agents is empty in a new journal, and nobody signs in to an account just to look. This script makes two agents,
each with a chat, on an account that does not exist.

> **Run it once, in an empty journal you made for it, and never in one that somebody uses.** It holds back jobs that every
> other journal needs. The agents can do no work: a message to one of them gets an error.

**`database/made-up/boxes.php`**

```php
<?php

declare(strict_types=1);

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Commands\FinishAccountLogin\FinishAccountLoginCommand;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;
use App\Engine\Drivers\Accounts\Jobs\RunAccountLogin;
use App\Engine\Options\Some;
use App\Models\User;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\OnServer;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Queue;

// Fills an empty journal with made-up agents, to look at the pages of the extension. Never run it in one that is used.
require getcwd().'/vendor/autoload.php';

$app = require getcwd().'/bootstrap/app.php';

$app->make(Kernel::class)->bootstrap();

// Nobody signs in for the made-up account, and no agent starts to work.
Queue::fake([RunAccountLogin::class, StartWithNotice::class]);

$user = User::query()->firstOrFail();

$app->make(CurrentActor::class)->actingAs($user->actorId(), static function () use ($app): void {
    $commands = $app->make(CommandBus::class);
    $provider = $app->make(AccountProviderRegistry::class)->all()[0];
    $models = $provider->models();

    $account = $commands->dispatch(new StartAccountLoginCommand(StartAccountLoginData::new($provider)));

    $commands->dispatch(new FinishAccountLoginCommand($account->id, true));

    foreach (['Packer', 'Printer'] as $name) {
        $app->make(AgentsApi::class)->start(
            new OnServer(),
            $provider,
            $models->cheapest()->key(),
            $models->lowestEffort()->key(),
            $name,
            new Some($account->id),
        );
    }
});

echo "Two agents are there.\n";
```

Run it in the folder of the journal:

```sh
docker compose exec app php vendor/acme/box-labels/database/made-up/boxes.php
```

Make your own records below the agents, with your commands.
