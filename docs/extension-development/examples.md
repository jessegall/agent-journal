# An example of a page

A page without records says little. With an example it shows what it looks like once it is used: the same page, filled
with records you made up. You write one class. The journal draws the rest.

## What the journal does

- An empty list page shows **View example** beside its own button. A page with records has it in its menu.
- The example opens at `/examples/` with the address of your page behind it. Your own page draws it.
- Around it stands a dashed line, with a bar that says **Example** and **Changes aren’t saved**, and **Close example**.
- Nothing leaves it. A press on an action says what it would do, from the label of that action: “Would mark done”.
  The browser holds every change, and the server refuses it too.

You can leave none of that out, and you don't have to build it.

## The class

**`src/Examples/BoxLabelsExample.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Examples;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\ListLandingData;
use App\Http\Data\ListPageItemData;
use App\Http\Examples\Attributes\ExampleOf;
use App\Http\Examples\ExampleId;
use App\Http\Examples\ListPageExample;
use Domain\BoxLabels\Http\Pages\BoxLabelsIndexPage;
use Override;

/**
 * The labels page with a few made-up labels.
 */
#[ExampleOf(BoxLabelsIndexPage::class)]
final class BoxLabelsExample extends ListPageExample
{
    #[Override]
    public function items(): array
    {
        return array_map(
            static fn (string $key): ListPageItemData => ListPageItemData::from([
                'key' => ExampleId::of($key),
                'label' => __("box_labels.example.{$key}"),
                'icon' => Icon::Lines,
            ]),
            ['winter-coats', 'kitchen'],
        );
    }

    #[Override]
    public function landing(): ListLandingData
    {
        return ListLandingData::from([
            'line' => __('box_labels.example.line'),
            'sections' => [],
        ]);
    }

    #[Override]
    public function actionsOf(string $key): Option
    {
        return new None();
    }
}
```

Name it in the domain class, under `extensions:`. Its texts stand in your language file.

- **Give each record an id with `ExampleId::of()`.** It begins with `example:`, so no real record can have it, and the
  journal refuses it everywhere else.
- **Read nothing.** No record, no Api and no setting: an example is the same for everybody and costs no query.
- **Count dates from `now()`**, so it never looks old.
- **Use names that are clearly made up**, and never those of a customer.

The page needs an address without a record in it, and no policy of its own.

## More than a list

| Your page has | Give |
|---|---|
| values beside its list | `ownValues()`, each by the name of the property |
| groups by status | nothing: put the group on each item with `withSection()` |
| groups of its own | `sections()` |
| records that open beside the list | `openedPage()`, `reader()` and `openedValues()` |
| a menu on its records | `actionsOf()`, with the same actions the real record has |
| actions that depend on what is stored | `exampleActions()` on the page, with those that always stay |

[`PlansExample`](../../domain/Plans/src/Examples/PlansExample.php) has records that open. Build the actions of a real
record from its status and its id, as `PlanActionsData::ofStatus()` does, and the example uses the same ones.

A value your domain gives every page with `sharedProps()` stays as it is, also in an example.

## A page that is no list

Let the class implement [`PageExample`](../../app/Http/Examples/Contracts/PageExample.php), and give all values of the
page in `values()`. The journal does not know where your empty page has room for the button, so place it yourself:

```vue
<script setup lang="ts">
import SeeExample from "@components/example/SeeExample.vue";
</script>

<template>
    <SeeExample href="/examples/box-labels/print/sheet" />
</template>
```

## Use example

Can a user start with what the example shows? Implement
[`UsableExample`](../../app/Http/Examples/Contracts/UsableExample.php) and name a dialog in `useDialog()`. The bar gets
**Use example**, which closes the example and opens your dialog on the page itself. Name the dialog on the page too, with
`#[Dialog]`.

- Show what comes before you make it, and let the user leave parts out.
- Make it with one command, so that all of it comes or nothing.
- Let the result of that command implement
  [`UndoableNotice`](../../app/Http/Pages/Contracts/UndoableNotice.php). Its notice then has an **Undo**. Undo deletes only
  what nobody changed since.

[`AutomationsExample`](../../domain/Automation/src/Examples/AutomationsExample.php) does all three.

## Test it

**`tests/BoxLabelsExampleTest.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Tests;

use Domain\BoxLabels\Examples\BoxLabelsExample;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\ChecksPageExamples;
use Tests\Support\EngineTestCase;

#[TestSubject(BoxLabelsExample::class)]
final class BoxLabelsExampleTest extends EngineTestCase
{
    use ChecksPageExamples;

    public function test_the_example_fits_the_page(): void
    {
        $this->actor();

        $this->assertExampleFitsItsPage($this->app->make(BoxLabelsExample::class));
    }
}
```

It fails when your page gets a value the example does not have, or one of another type. So an example never falls behind
its page.
