# A setup of its own

Some extensions need a few answers before they are of use, such as the name of a first team. A **setup** asks them, step
by step, right after the install.

- After an install from a link, the first step opens by itself, once.
- **Later** leaves it for another time. The page of the extension then has **Set up**.
- A user is never held in it: they can go anywhere else, and are not brought back.
- While the extension is switched off or uninstalled, none of its pages open.

The example below asks for two things for Box labels. A complete one is in
[the example extension](../../tests/Fixtures/Packages/test-extension/src/Setup/NotesSetup.php).

## The setup

**`src/Setup/LabelsSetup.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Setup;

use App\Engine\Setups\Contracts\SetupSource;
use App\Engine\Setups\Dto\Setup;
use App\Engine\Setups\Dto\SetupStage;
use Override;

/**
 * The steps an owner goes through after installing Box labels.
 */
final readonly class LabelsSetup implements SetupSource
{
    #[Override]
    public function setup(): Setup
    {
        $stages = [SetupStage::at('box-labels.setup.box'), SetupStage::at('box-labels.setup.printer')];

        return Setup::ofExtension('box-labels', __('box_labels.domain.title'), $stages);
    }
}
```

Name it in `extensions:` of [your domain class](domain-class.md#the-attribute-registers). Each stage names the route of
a step, in order.

**The key is the name of your package after the slash**: `box-labels` for `acme/box-labels`. An install with another
key, or with a key that is taken, is refused. That also means one setup to a package.

## A step

**`src/Http/Pages/Setup/BoxSetupPage.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Http\Pages\Setup;

use App\Http\Layouts\Setups\ExtensionSetupStepPageLayout;
use App\Http\Middleware\OwnerGuard;
use App\Http\Middleware\RecordSetupStep;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\BoxLabels\Http\Requests\BoxSetupRequest;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[PageRequest(BoxSetupRequest::class)]
#[Route('/setup/box-labels/box', 'box-labels.setup.box', ['auth', OwnerGuard::class, RecordSetupStep::class])]
final class BoxSetupPage extends ExtensionSetupStepPageLayout
{
    #[Override]
    public function component(): string
    {
        return 'box-labels/Setup';
    }

    #[Override]
    public function title(): string
    {
        return __('box_labels.setup.box.title');
    }

    #[Override]
    protected function line(): string
    {
        return __('box_labels.setup.box.line');
    }
}
```

**`src/Http/Requests/BoxSetupRequest.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Http\Requests;

use App\Http\Requests\Setup\SetupStepRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The request of the first step.
 */
#[Scoped]
final class BoxSetupRequest extends SetupStepRequest {}
```

`box-labels.setup.printer`, the second stage, is a page and a request of the same make, with `printer` for `box`.

- **The address is yours to choose**, such as `/setup/box-labels/box`. The request of a step extends `SetupStepRequest`.
- `ExtensionSetupStepPageLayout` stands in `App\Http\Layouts\Setups`. It draws the step inside the journal, with the
  count of steps, **Later**, **Back** and **Next** or **Done**. You give the heading and the line.
- `RecordSetupStep` notes how far the user came. Leave it out, and the journal does not know the setup was begun.
- `OwnerGuard` keeps the step for owners, who install extensions.
- **Each step has a request of its own**, as above.
- **The component must not be in the folder `setups`.** Pages there are drawn without the frame of the journal.

**`resources/js/pages/box-labels/Setup.vue`**

```vue
<script setup lang="ts">
import ExtensionSetupStepPageLayout from "@layouts/ExtensionSetupStepPageLayout.vue";
import type { ExtensionSetupFrameData, SetupHeaderData, SetupStepLayoutData } from "@generated/types/core";

// ----------[ Setup ]----------

defineProps<{
    header: SetupHeaderData;
    layout: SetupStepLayoutData;
    frame: ExtensionSetupFrameData;
}>();
</script>

<template>
    <ExtensionSetupStepPageLayout :header="header" :layout="layout" :frame="frame" />
</template>
```

**Next** goes to the step after. **Done**, on the last step, goes to the page of your extension.

## A step that asks something

A step with fields sends them to a controller of your own:

1. Put your fields between the tags of `ExtensionSetupStepPageLayout`, pass `is-form`, and send the form on `@primary`.
2. Give the button no address in the page, so it sends the form in place of going on:

   ```php
   #[Override]
   protected function primary(): Option
   {
       return new Some(new SetupActionData(__('box_labels.setup.next'), new None()));
   }
   ```
3. In the controller, save the answer and redirect to the next step. After the last step, redirect to
   `route('setups.done', 'box-labels')`.

Ask for a sign-in or a key with what the journal has, Integrations and Secrets, not with a field of your own.
