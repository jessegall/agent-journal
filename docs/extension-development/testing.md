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
        $this->assertRaised(BoxLabelCreated::class, fn (BoxLabelCreated $event) => $event->labelId === $label->id);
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
| an agent | `$this->agentActor()`, without a trait |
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
| `$this->recordEvents()` | keeps the events from now on; call it before what raises them |
| `$this->assertRaised(Event::class, fn ($event) => …)` | the event was raised, and it matches |
| `$this->assertNotRaised(Event::class)` | it was not |
| `$this->domain(SomeApi::class)` | the front door of another domain, to make a record there |
| `$this->restartDomains()` | reads the list of domains again, after you switched one |

A test runs with exception handling off, so you see the real error. To check a "not found" page, switch it on first:

```php
$this->withExceptionHandling();
$this->get('/box-labels/unknown')->assertNotFound();
```

`#[TestSubject(…::class)]` in `Tests\Support\Attributes` names the one class a test class tests. A subject has one test
class, so a second one with the same subject stops the tests before they start. A script goes by its path.

## Check one extension

From the development copy, run the checker with your Composer package name. It uses the working copy in
`packages/` when it finds your package there. It can also check a package that Composer installed from a repository.

```sh
docker compose exec app composer extension:check -- acme/box-labels
docker compose exec app composer extension:check -- acme/box-labels --changed
```

The first command checks the package's PHP layout, PHP types, architecture rules, screen types, frontend tests and
PHP tests. It lists the result of each step at the end, with the number of files the architecture rules judged and
counts for rules that reported a finding. `--changed` limits the inputs to files changed since the Git checkout's
last commit, including untracked files. Use the full command before publishing.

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
uses that term. The naming rule applies that declaration only to the package and still checks verbs and prose.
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
