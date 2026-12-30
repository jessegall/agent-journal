# Change what is there

Your extension can change the journal without a change in the journal's own files. So your copy keeps merging easily with
a newer journal.

| You want to change | Write | Works after |
|---|---|---|
| words | `lang/en/<file>.php` | a restart |
| colours | `resources/css/journal.css` | a build |
| how something looks | a Vue file under `replaces/` | a build |
| what is there at all | `disables:` in the domain class | a restart |
| where a page stands in the menu at the left | [a class that arranges it](domain-class.md#change-the-menu) | a restart |
| what a page does | a page of your own at the same address | a restart |

On your own machine the development server builds by itself when it starts again:
[the loop](first-extension.md#the-loop).

## Words

Make a file with the same name as the journal's, and put only the lines in it that change. This one lets the menu say
"Conversations" in place of "Chats":

**`lang/en/chat.php`**

```php
<?php

declare(strict_types=1);

// The same file name as the journal's own, with only the words that change.
return [
    'navigation.label.chats' => 'Conversations',
];
```

The journal's texts are in `lang/en`, and in `lang/en` of each folder in `domain`. Search there for the words you see on
the screen, and take the file name and the key.

- **Which file wins?** The one of the domain that stands last in `config/journal.php`. So your line stands below the
  domain whose words you change.
- **Some words do not change this way**: those with `frontend.` at the start of their key. They are written into the
  browser's files with the journal itself. Replace the Vue file that shows them.

## Colours

The journal names its colours once, in `resources/css/app.css`: under `:root` for the light theme, and under `.dark` for
the dark one. Your file gives a name another colour:

**`resources/css/journal.css`**

```css
/* The colours of the journal while this package is there. */
:root {
    --brand: #0f766e;
}

.dark {
    --brand: #5eead4;
}
```

Give both themes a colour, and check that text stays readable on it. Names you may want: `--brand`, `--brand-text` and
`--on-brand`, `--bg` for the page, `--side` for the menu, `--text` for text, and `--border` for lines.

The file is plain CSS, so it can hold more than colours. Be careful with that: any commit of the journal can change what
your rule points at.

## A Vue file

Take the path of the journal's file, from the top of the repository, and put yours at that path under `replaces/`.
Everything that draws the journal's file then draws yours. It works for a page, for a button, and for the frame around
all pages.

To replace `domain/Chat/resources/js/pages/chat/Chat.vue`, you write:

**`replaces/domain/Chat/resources/js/pages/chat/Chat.vue`**

```vue
<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import Chat from "@domain/chat/pages/chat/Chat.vue";
import type { ChatShowPage } from "@generated/types/chat";

/**
 * A chat of the journal with the notes beside it. The import above gives the journal's own chat, so its tabs, pins and
 * cards stay as they are.
 */

// ----------[ Setup ]----------

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const page = usePage<ChatShowPage & { notes?: string[] }>();
</script>

<template>
    <!-- While the package is switched off no notes come along, and the chat stands alone. -->
    <Chat v-if="!page.props.notes" v-bind="page.props" />
    <div v-else class="grid h-full grid-cols-[213px_1fr]">
        <ul class="overflow-y-auto border-r border-border p-3" data-notes>
            <li v-for="(note, place) in page.props.notes" :key="place" class="truncate">{{ note }}</li>
        </ul>
        <Chat v-bind="page.props" />
    </div>
</template>
```

This one adds a column beside the chat, and draws the journal's own chat inside it. When your file imports the file it
replaces, it gets the journal's own. Do that whenever you can: then you also get what the journal changes in it later.

- **Take the same props and slots** as the file you replace. Others keep using it the way they did.
- **Is a value missing in the page?** `sharedProps()` of your domain class gives every page a value:
  [Values for every page](domain-class.md#values-for-every-page). The example above gets `notes` that way.
- **It is yours to keep up to date.** When the journal changes the original, yours stays as it is.
  [Move to a newer commit](journal-version.md#move-to-a-newer-commit) shows how you see that.
- **Two extensions, one file?** One of the two is used, and nothing warns you.

## Something gone

Name the class in `disables:` of your domain class:

```php
use Domain\Scripts\ScriptsDomain;

#[Registers(
    disables: [ScriptsDomain::class],
)]
```

| You name | What goes |
|---|---|
| a domain | all of it, together with every domain that needs it |
| a page, a tab or a card | that one, with its address and its button |
| a tool | agents cannot call it any more |
| a listener | that one reaction to an event |
| a class in `extensions:` of another domain | that one part, such as an item in a menu or a part of the overview |

Name nothing else there. A command, for example, is still sent by the pages and tools around it.

While your domain runs, a domain you disable is off, and nobody can switch it on in the settings. Switch your own domain
off, and it is back. **Nothing is deleted**: its tables and their rows stay.

- **Which domains go along?** Those that name it under `required:` in their domain class, and those that need them.
- **You cannot disable a domain that your own domain needs.** The journal then ignores your whole list.
- **Agents and Inboxes always run.** You can disable a page or a tool of them.
- **A link to a page you disable breaks.** Links in the journal use the name of its route. Put a page of your own at that
  address, as below.

## What a page does

There is no way to change one method of a class of the journal. You put a page of your own at the same address instead.
This one takes the place of the list of scripts:

**`src/Http/Pages/PackagedScriptsPage.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\PackagedScripts\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Scripts\Http\Layouts\ScriptsPageLayout;
use Domain\Scripts\Http\Requests\ScriptIndexRequest;

/**
 * A page of a package at the address of the journal's list of scripts.
 */
#[Route('/scripts', 'scripts.index')]
#[PageRequest(ScriptIndexRequest::class)]
final class PackagedScriptsPage extends ScriptsPageLayout {}
```

And in the domain class:

```php
#[Registers(
    pages: [PackagedScriptsPage::class],
    disables: [ScriptsIndexPage::class],
)]
```

- **Take the same address and the same name** of the route, as links in the journal use both.
- **Build on the layout of the journal's page** when it is not `final`, as here. You then write only what is different.
  Methods that are `final` in the layout cannot change: build on `ListPageLayout` yourself if you need them.

A tool goes the same way: disable the journal's, and give yours the same name.

## Something on every page

Three Vue files are found by their name, and drawn as long as your domain runs:

| File | Where it is drawn |
|---|---|
| `resources/js/layouts/FrameSection.vue` | in the frame around every page, such as a window that stays open while you go to another page |
| `resources/js/layouts/ShellSection.vue` | as a row above the pages in the sidebar |
| `resources/js/layouts/ShellFooterSection.vue` | as a row at the foot of the sidebar |

`domain/Chat` has the first and `domain/Notifications` the second. This one puts the number of labels in the
sidebar, with the way to them:

**`resources/js/layouts/ShellSection.vue`**

```vue
<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import CountBadge from "@components/display/CountBadge.vue";
import SidebarRow from "@components/shell/SidebarRow.vue";
import { index } from "@generated/routes/box-labels";

/**
 * The number of labels, with the way to their page.
 */

// ----------[ Setup ]----------

defineProps<{
    isMini?: boolean;
}>();

// ----------[ Composables ]----------

const page = usePage<{ boxLabels: { label: string; count: number } }>();
</script>

<template>
    <SidebarRow
        icon="lines"
        :label="page.props.boxLabels.label"
        :href="index.url()"
        :is-mini="isMini"
        data-box-labels
    >
        <CountBadge
            :count="page.props.boxLabels.count"
            :class="{ 'pointer-events-none absolute -top-[3px] -right-[5px]': isMini }"
        />
    </SidebarRow>
</template>
```

The two of the sidebar get `isMini`: true while it is folded to icons. They may emit `opened`, which closes the sheet the
sidebar is in on a phone. This one takes its values from `sharedProps()`, as in
[Values for every page](domain-class.md#values-for-every-page). Put one row in each, not more.

## Use the journal's own parts

Your Vue files can import these from the journal:

| Import | What it is |
|---|---|
| `@components/…` | buttons, icons, lists, dialogs, forms: `resources/js/components` |
| `@layouts/…` | the frame and the kinds of page: `resources/js/layouts` |
| `@shared/…` | small helpers, such as `format.ts` for dates: `resources/js/shared` |
| `@generated/types/…` | the types of what PHP sends |
| `@generated/routes/…` | the addresses, by the name of the route |
| `@domain/agents`, `@domain/chat`, `@domain/questions`, `@domain/automation`, `@domain/profiles`, `@domain/toolkits` | the Vue files of those six domains |

A package brings no npm packages of its own: the journal is built with its own `package.json` only.

## What stays when your extension is switched off

A user can switch your domain off in the settings. Its pages, tools, menu items and `disables:` stop. What was built
stays: **words, colours and replaced Vue files**, until you take the package out of your copy.

So a replaced file has to work without your domain too. The example above does: without `notes`, it draws the journal's
own chat and nothing else. [Switch it off, or take it out](install-and-update.md#switch-it-off-or-take-it-out) has the
whole list.
