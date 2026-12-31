# Your first extension

You go from an empty folder to a page in the journal where you create labels for boxes. It takes four steps. The code is
complete: copy it, and it runs.

You need [Git](https://git-scm.com) and Docker with Compose. PHP, Composer and Node run inside Docker, so you install
none of them.

## Step 1. Start a journal to develop in

Fork `jessegall/agent-journal` on GitHub with all its branches: the code you build on stands on the branch `version-6`.
Then take your fork to your machine:

```sh
git clone --branch version-6 https://github.com/acme/agent-journal.git journal
cd journal
```

Write its settings. The script gives this journal a name in Docker, ports and keys of its own, so it runs beside any
other journal on your machine and shares no data with it:

```sh
sh .docker/dev/write-settings.sh
```

It prints the address your journal gets: <http://localhost:54700>, or <http://localhost:56700> when you run one already.

Start it, and fill it. The first time takes a while, as Docker downloads and builds a lot.

```sh
docker compose up -d --build app web vite reverb queue
docker compose exec app composer install
docker compose exec app php artisan migrate
docker compose restart app queue vite
```

`composer install` says about some classes that they do "not comply with psr-4". Those are examples in the journal's own
tests. You can ignore it.

Open the address and make your account. You have a journal.

Done with it? `docker compose down --volumes --rmi local` in its folder removes its containers, its data and its images,
and nothing of another journal. Then delete the folder.

## Step 2. A domain that does nothing yet

Make a folder for your extension inside the copy, at `packages/box-labels`:

```sh
mkdir -p packages/box-labels
echo /packages >> .git/info/exclude
```

The second line keeps the folder out of your copy of the journal: later it becomes a repository of its own. It has to
stand inside the copy, as Docker shows Composer only that folder.

Now make three files in `packages/box-labels`.

**`composer.json`**

```json
{
    "name": "acme/box-labels",
    "description": "Labels for the boxes in a warehouse.",
    "type": "library",
    "require": {
        "php": "^8.6"
    },
    "autoload": {
        "psr-4": {
            "Domain\\BoxLabels\\": "src/"
        }
    },
    "scripts": {
        "test:extension": "@php ../../tests/bin/extension.php test"
    }
}
```

**`src/BoxLabelsDomain.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use Override;

/**
 * Labels for the boxes in a warehouse.
 */
#[Registers]
final readonly class BoxLabelsDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return __('box_labels.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('box_labels.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    #[Override]
    public function listeners(): array
    {
        return [];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [];
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::none();
    }
}
```

**`lang/en/box_labels.php`**

```php
<?php

declare(strict_types=1);

return [
    'domain.description' => 'Labels for the boxes in a warehouse.',
    'domain.title' => 'Box labels',
];
```

The domain class is the heart of every extension. `#[Registers]` will name your classes; the methods answer what the
journal asks each domain. Its folder of migrations does not have to exist yet.

Tell Composer where the package stands, and add it:

```sh
docker compose exec app composer config repositories.box-labels \
    '{"type": "path", "url": "packages/box-labels", "options": {"symlink": false}}'
docker compose exec app composer require acme/box-labels:@dev
```

Composer copies the folder to `vendor/acme/box-labels`. The journal reads that copy, not your folder. Keep
`"symlink": false`: the frontend build does not read a linked folder.

Then add your domain to the end of the list:

**`config/journal.php`**, in your copy of the journal

```php
use Domain\BoxLabels\BoxLabelsDomain;

// …

    'domains' => [
        // …
        JournalLinksDomain::class,
        BoxLabelsDomain::class,
    ],
```

And start the journal again, so it reads the list:

```sh
docker compose restart app queue vite
```

Open **Settings**. **Box labels** stands in the list under **Domains**, and its page has a switch.

## Step 3. A record, and a page to make one

A label has a title. For that you need a table, a model, and a command that creates one.

**`database/migrations/2027_02_01_100000_create_box_labels_table.php`**

```php
<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A label for a box.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('box_labels', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64);
            $table->string('title', 200);
            $table->timestampsTz();
        });
    }
};
```

**`src/Data/CreateBoxLabelData.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new label is made with.
 */
final class CreateBoxLabelData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Max(200)]
        public readonly string $title,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $title): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
```

**`src/Events/BoxLabelEvent.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a label. A page that shows labels listens for this.
 */
interface BoxLabelEvent extends BusMessage
{
    /**
     * The id of the label.
     */
    public string $labelId { get; }
}
```

An open page follows this group of events, never one event by itself. So every event of a label that you add later
reaches the page too.

**`src/Events/BoxLabelCreated.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Events;

/**
 * A label was created.
 */
final readonly class BoxLabelCreated implements BoxLabelEvent
{
    public function __construct(public string $labelId, public string $actorId) {}
}
```

**`src/Resources/BoxLabelResource.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A label as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class BoxLabelResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $title,
    ) {}
}
```

**`src/Models/BoxLabel.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Pages\Contracts\ListedRecord;
use Domain\BoxLabels\Data\CreateBoxLabelData;
use Domain\BoxLabels\Events\BoxLabelCreated;
use Domain\BoxLabels\Events\BoxLabelEvent;
use Domain\BoxLabels\Resources\BoxLabelResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Override;

/**
 * A label for a box.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $title
 */
#[Table('box_labels')]
#[ReloadSignal(BoxLabelEvent::class)]
final class BoxLabel extends RootModel implements ListedRecord
{
    use BelongsToOneActor;

    /**
     * Creates a label of the actor.
     */
    public static function create(Actor $actor, CreateBoxLabelData $data): self
    {
        $label = new self();

        $label->setActor($actor);
        $label->fillFromData($data);
        $label->save();
        $label->raise(new BoxLabelCreated($label->id, $label->actor_id));

        return $label;
    }

    #[Override]
    public function asResource(): BoxLabelResource
    {
        return BoxLabelResource::from($this);
    }

    #[Override]
    public function toListItem(): ListPageItemData
    {
        return ListPageItemData::atRoute($this->id, $this->title, Icon::Lines, 'box-labels.index');
    }
}
```

**`src/Commands/CreateBoxLabel/CreateBoxLabelCommand.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Commands\CreateBoxLabel;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\BoxLabels\Data\CreateBoxLabelData;
use Domain\BoxLabels\Resources\BoxLabelResource;

/**
 * Creates a label.
 *
 * @extends Command<BoxLabelResource>
 */
#[PageCommand(PageAccess::Everyone, PageOutcome::NewRecord)]
final readonly class CreateBoxLabelCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public CreateBoxLabelData $data) {}
}
```

A page runs only a command that says so with `#[PageCommand]`. `PageAccess::Everyone` lets every signed-in user run it,
and `PageAccess::Owners` only the owners of the journal. Without either, the command names the policy of its record, such
as `#[Policy(BoxLabel::class, Authorize::Update)]`, and that policy decides. `PageOutcome` says where the user is once it is
done: `NewRecord` opens the page of the label when its resource names one, and `List` goes back to the list after a delete.

**`src/Commands/CreateBoxLabel/CreateBoxLabelHandler.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Commands\CreateBoxLabel;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\BoxLabels\Data\CreateBoxLabelData;
use Domain\BoxLabels\Models\BoxLabel;

#[Handles(CreateBoxLabelCommand::class)]
final readonly class CreateBoxLabelHandler extends CommandHandler
{
    /**
     * Creates the label.
     */
    public function handle(Actor $actor, CreateBoxLabelData $data): BoxLabel
    {
        return BoxLabel::create($actor, $data);
    }
}
```

In the journal every change goes the same way: somebody sends a **command**, its **handler** calls the **model**, and
the model raises an **event**. The page listens to that event, so a new label shows at once for everybody who looks.

The page needs no Vue file. The journal draws every list page the same way; yours says what is on it.

**`src/Http/Pages/BoxLabelsIndexPage.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Http\Pages;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use App\Http\Screens\Attributes\Route;
use Domain\BoxLabels\Commands\CreateBoxLabel\CreateBoxLabelCommand;
use Domain\BoxLabels\Models\BoxLabel;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every label, the newest first.
 *
 * @extends ListPageLayout<BoxLabel>
 */
#[TypeScript]
#[Route('/box-labels', 'box-labels.index')]
final class BoxLabelsIndexPage extends ListPageLayout
{
    #[Override]
    public function title(): string
    {
        return __('box_labels.title');
    }

    #[Override]
    protected function query(): ListSource
    {
        return new ListQuery(BoxLabel::query()->latest('id'));
    }

    #[Override]
    protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(Icon::Lines, __('box_labels.empty.title'), __('box_labels.empty.text'));
    }

    #[Override]
    protected function actions(): PageActionSetData
    {
        return PageActionSetData::withPrimary(
            PageActionData::dialog(__('box_labels.new'), DialogReferenceData::to(CreateBoxLabelCommand::class)),
        );
    }

    #[Override]
    protected function creationForms(): array
    {
        $title = CreationFieldData::text('title', __('box_labels.field'), __('box_labels.field'));

        return [
            CreationFormData::forCommand(
                CreateBoxLabelCommand::class,
                __('box_labels.new'),
                [$title],
                __('box_labels.create'),
            ),
        ];
    }

    #[Override]
    protected function listHref(): string
    {
        return route('box-labels.index');
    }

    #[Override]
    protected function wayLine(): string
    {
        return __('box_labels.way');
    }
}
```

Give the page its words:

**`lang/en/box_labels.php`**

```php
<?php

declare(strict_types=1);

return [
    'create' => 'Create label',
    'domain.description' => 'Labels for the boxes in a warehouse.',
    'domain.title' => 'Box labels',
    'empty.text' => 'Create one',
    'empty.title' => 'No labels',
    'field' => 'What is in the box',
    'navigation.label' => 'Labels',
    'new' => 'New label',
    'title' => 'Labels',
    'way' => 'Say what is in a box',
];
```

And name the new classes in the domain class. The changed parts:

**`src/BoxLabelsDomain.php`**

```php
use App\Engine\Domains\NavigationItem;
use App\Enums\Icon;
use Domain\BoxLabels\Commands\CreateBoxLabel\CreateBoxLabelCommand;
use Domain\BoxLabels\Http\Pages\BoxLabelsIndexPage;
use Domain\BoxLabels\Models\BoxLabel;

#[Registers(
    models: ['box_label' => BoxLabel::class],
    commands: [CreateBoxLabelCommand::class],
    pages: [BoxLabelsIndexPage::class],
)]
final readonly class BoxLabelsDomain implements Domain
{
    // …

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem('box-labels.index', __('box_labels.navigation.label'), Icon::Lines, position: 5),
        );
    }
}
```

`box_label` is the name of the record's type. The whole journal shares such names, and the class names of commands too.
That is why they begin with the name of the domain here: see
[Names the whole journal shares](how-it-fits.md#names-the-whole-journal-shares).

Copy the package again, make the table, write the types the frontend uses, and start again:

```sh
docker compose exec app composer reinstall acme/box-labels
docker compose exec app php artisan migrate
docker compose exec app npm run types:generate
docker compose restart app queue vite
```

`types:generate` prints many lines about references it replaces. It worked when you see "All done!" at the end.

Open **Labels** in the menu at the left, press **New label**, and fill in *Winter coats*. The label stands in the list.

## Step 4. A test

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

Make the database the tests use, once, and copy the package again. Then run your tests:

```sh
sh tests/bin/prepare-hook-test-database.sh
docker compose exec app composer reinstall acme/box-labels
docker compose exec app vendor/bin/phpunit vendor/acme/box-labels/tests
```

[Testing](testing.md) says what else you can check.

## The loop

After a change you do this, in the folder of the journal:

```sh
sh .docker/dev/extension.sh acme/box-labels
```

It copies the package, runs its migrations, writes the types of its pages and starts the journal again. Those are the
four commands you ran in step 3. A package that is a Git clone in `vendor` is not copied: you change it right there.

You need no restart to run your tests: they start the code anew each time.

Take care with `composer update acme/box-labels`: it does not copy your changes, because the version of the package is
still the same. `composer reinstall` does.

## Keep it

So far your extension lives on your machine only. Give it a repository of its own. Make an empty one on GitHub, such as
`acme/box-labels`, and push your folder to it:

```sh
cd packages/box-labels
git init --initial-branch=main
git add --all
git commit -m "Labels for boxes"
git remote add origin https://github.com/acme/box-labels.git
git push --set-upstream origin main
cd ../..
```

Then let your copy of the journal take the package from there:

```sh
docker compose exec app composer config repositories.box-labels vcs https://github.com/acme/box-labels.git
docker compose exec app composer require acme/box-labels:dev-main --prefer-source
```

`--prefer-source` makes `vendor/acme/box-labels` a Git clone of your repository. From now on you change your extension
right there: no copying any more, only the restart. Commit and push from that folder too. You can delete
`packages/box-labels`.

Is your repository private? Then Composer needs a key to read it. The manual of Composer
[says how you give it one](https://getcomposer.org/doc/articles/authentication-for-private-packages.md).

<details>
<summary>Do you work on Linux? Make the folder yours.</summary>

Composer runs as root in the container, so the folder belongs to root. These two lines let you change the files, and let
Git in the container still read them:

```sh
sudo chown -R "$(id -u):$(id -g)" vendor/acme/box-labels
docker compose exec app git config --global --add safe.directory /app/vendor/acme/box-labels
```

</details>

Last, commit your copy of the journal:

```sh
git add composer.json composer.lock config/journal.php resources/js
git commit -m "Add box labels"
git push
```

Do this only when Composer takes the package from its repository. With the folder `packages/box-labels` in
`composer.json`, nobody else can install your copy.

Whoever installs a journal from your copy has your extension now.

## What next

- [What an extension can do](what-is-possible.md) shows what else you can add or change.
- [Which journal your extension fits](journal-version.md) says how to write down the commit you made this on.
