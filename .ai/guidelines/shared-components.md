# The frontend is built from the shared library

Shared Vue components live in `resources/js/components/<type>` and are imported as `@components/<type>/<Name>.vue`. Group them by what they do, such as `button`, `dialog`, `form`, `list` and `menu`. Layouts live in `resources/js/layouts` and use the `@layouts` alias. Shared TypeScript modules use `@shared`. A part only one domain uses lives in that domain’s own `domain/<Domain>/resources/js/components/<type>`, and a layout only one domain uses in its `domain/<Domain>/resources/js/layouts`; a part or layout a second domain or core needs moves to the shared folders. Keep components specific to one page in that page’s `pages/<page>/partials` folder. Pages compose those parts from server-provided data and wording.

- Before writing any markup that draws a control or a surface (a button, a tab, a dialog or any of its parts, a menu, a list row, a field, a badge, an empty or loading state, a pager), find the library part that draws it and use it. Search the library folder first; never rebuild one inside a page, panel or domain.
- A page never restyles a library part to make it look right, such as adding a cursor, padding or colours to one tab bar. When a part looks wrong in one place, fix it in the library so every use gets the fix, or add a variant to the part.
- A part that holds content, such as a dialog, has no padding around its slot and no switch to turn one off; see "Pages are
  configured by the backend".
- A missing piece is added to the library, small and on its own, in the same change that needs it. It takes props for what varies and slots for what it holds, so it can be combined with other parts, never a large component that does several jobs.
- Two pieces of markup that draw the same thing are one library part. When you find a local copy while working, move it into the library and point every copy at it.
- Markup is the same when an element with at least one other in it stands in two places, in two files or twice in one, the
  library and the layouts included, and shares four of every five of its styling classes there. The same part in other
  colours or sizes counts too (`SharedMarkupValidator`). `php tools/refactor extract-components` shows the component it
  would write for each group and why it leaves the others; with `--apply` it writes them.
- A template nests at most six levels below the file's own `<template>`; every tag counts, an inner `<template>` too
  (`TemplateDepthValidator`). `php tools/refactor flat-templates` moves a piece that is one thing on the screen to a
  component of its own. First see whether an element around the piece is needed at all, or whether a shared part draws it.
- A button is the component of its look, never a look chosen by a prop: `PrimaryButton` for what the page or dialog is
  about, `SecondaryButton` beside it, `GhostButton` for a quiet one such as Cancel, `DangerButton` for what cannot be
  undone, `CardButton` for a choice drawn as a card, `IconButton` for an icon alone. All stand on `BaseButton`, which is a
  link when it has an address and shows the spinner while pending; a button with a look of its own stands on it too. A
  `<button>` element is written nowhere else (`ButtonElementValidator`).
- A value between two tags stands on a line of its own when the line is too long, never with its braces broken over the tag
  (`npm run format`). An element that keeps line breaks gets its text with `v-text` (`PreservedTextValidator`).
- An action shown as an icon alone is the library's `IconButton`: only the icon, without a border, with a background on
  hover. A button that changes its action, such as from send to stop, stays in the same place with the same size.
- A domain shows another domain's UI only through that domain's `exports` folder, never by importing its pages or generated types.
- Every library part keeps its own test beside it, and a new variant or slot comes with its test.
