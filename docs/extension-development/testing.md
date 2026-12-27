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

## Check the style and the types

The journal formats its code with [Pint](https://laravel.com/docs/pint) and checks its types with
[PHPStan](https://phpstan.org). Both work on your folder too, with the settings of the journal:

```sh
docker compose exec app vendor/bin/pint packages/box-labels
docker compose exec app vendor/bin/phpstan analyse --memory-limit=1G packages/box-labels/src
```

The journal also has a few hundred rules of its own about how code is built. They only judge the folders `app` and
`domain`, so they never judge your package. To write code that fits in, read
[Developing the Journal](../../.ai/guidelines/developing-the-journal.md): it says the same in words.

## Look at it

A test does not see what a user sees. Open the page in your journal, try the action, and look at it in a narrow window
and in the dark theme too.
