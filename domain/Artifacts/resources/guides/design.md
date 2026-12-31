# The guide for a design

**Before you draw.** Write one sentence: what must somebody be able to do or see here? A screen that does not help with
that sentence goes.

**Look at what is there.** Never draw a screen again that the owner already approved.

**Take components from the design system.** The answer names it under `designSystem`. Its stylesheet is in every
screen by itself. Once a person said yes to it, you also get its values and the classes of each component: use them.
Look a part up with `design_systems_search`, and read its `preview.html` with `artifacts_read`. Draw one yourself only
when it has none, and say so when you hand over.

**First the whole, then the parts.** Publish a first version soon, rough.

**One thing leads.** On each screen one thing is largest or darkest. All else is quieter. If everything has a border,
nothing has.

**Group with space, not with boxes.** What belongs together stands close. A card is for a thing you can open or move.

**Few sizes.** Three sizes of text and two weights are enough. Body text 14 to 16 pixels, lines of 45 to 75 characters.
Everything stands on a few common lines, in steps of 4.

**Colour says something.** One accent, for what you do or what needs you. State never by colour alone. Text at least
4.5 to 1 against its ground.

**Real words.** Names and texts as they would really be: short, long, and one that is too long. Words from the product,
never slogans.

**What gives a machine away.** Washes from one colour into another. A coloured edge on the left of every box. Emoji as
icons. Three equal columns with an icon, a title and a line. Everything centred. Shadows and glows without a reason.
Badges everywhere. Round figures nobody measured, stars and quotes nobody gave.

**Draw the hard ones.** Empty, much, broken, loading, and on a phone. That is where a design shows whether it holds.

**It is seen still.** What only appears once a script ran is not there. A person may also **play** it, with its
scripts.

**Make up only what is plainly made up,** and never a result, a customer or a number that looks like a fact.

**Then go over it once** as somebody who sees it for the first time: what do I see first? What can I not read? What is
empty? Repair that, once.

## What stays

- Text, tables, fields and SVG. Styles in `style.css`. Fonts as WOFF2 in `fonts/`.
- No link leads anywhere: leave `href` out. Only a link to a place in the same screen keeps it, `href="#terms"`, and
  scrolls there when somebody plays it.
- What opens another screen is a link to it: `<a href="screen:done">`, with the name in `artifact.json`, also around a
  whole row. Make every way through the design work like that; you write no script for it. A button says it with
  `data-screen="done"`. A link to another artifact is `<a href="artifact:<id>">`, with `/name` for one screen of it.
- A `<script>` in a screen runs only when somebody plays it, the first time its screen is shown. All screens share one
  page, so give what a script declares at the top a name no other screen uses. Nothing is loaded or sent, and there is
  no storage.
- No pictures yet: draw them as SVG.
- Draw an icon once as a `symbol`, and use it with `<use href="#name">`.
- Nothing from outside.
