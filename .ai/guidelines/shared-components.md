# Components

`resources/js/components/<type>` is the library: the parts any page could use. The design system has a page for each one.

## Where a part goes

- In the library when any page could use it exactly so, without knowing the feature. Else in its domain's
  `resources/js/components/<type>`, or in `pages/<page>/partials` when one page has it. A layout goes in `layouts` the same way.
- A domain shows a part of another domain only from that domain's `exports` folder.
- Only the library may hold a part nothing uses yet. Any other component, partial, layout or module goes as soon as nothing uses
  it. A use in a test does not count.
- A folder has a plain name in small letters.

## Using the library

- Before you write a button, a tab, a dialog, a menu, an item, a field, a badge, a notice or an empty state, find the part that
  draws it.
- A part that looks wrong in one place is fixed in the library, never restyled by a page.
- The same markup in two places becomes one part, also when it differs in colour or size.
- A part that holds content has no padding around its slot, and no switch for one. The content brings its own, and nothing
  undoes a padding with a negative margin. Only a header, a footer and a part around a label has padding.
- A button is the component of its look: `PrimaryButton`, `SecondaryButton`, `GhostButton`, `DangerButton` (red with white words, for what
  cannot be undone), `IconButton`, `CloseButton`. All stand on `BaseButton`, and no other file writes a button element.
- In a header the dots come straight after the title or the last tab. The buttons that act stand at the right, and the cross last.

## Writing one

- Small, with props for what varies, events for what happens and slots for what it holds. A prop never carries what the
  component can work out or read itself.
- The script stands in sections under their dividers, without other comments: Types, Setup, State, Composables, Computed, Watchers,
  Lifecycle, Methods. `php tools/refactor component-sections --apply` sorts it.
- A template nests at most six levels. First see whether an element is needed at all, or whether a shared part draws it.
- A condition asks for the value itself, `v-if="title"`. Three or more conditions after each other are one named case, drawn
  by `SwitchCase`.
- What a component does depends on the room it has, not on the window: use a container query.
- A part with behaviour of its own, such as a menu or a field that keeps a draft, has a test beside it. One that only
  draws has none.
