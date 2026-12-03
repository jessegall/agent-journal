# Journal

The design system of the agent journal (version 6), built from its code: the tokens in `resources/css/app.css` and the library components in `resources/js/components/library`. Every design of a journal screen is drawn with these values and components, so a design looks like the real journal.

The journal is a quiet work tool. Warm stone neutrals, one near-black (light) or near-white (dark) brand colour, small controls, hairlines instead of shadows, and colour kept for state.

## The rules every screen follows

1. **Buttons are small.** Page and row actions use a Button of `size="sm"`: 24 px high, text-small (12 px), padding 0 9 px, radius-button (7 px). md (28 px) is for dialog footers. At most one primary per view.
2. **Row actions are icon buttons with tooltips.** A list row's actions are sm IconButtons (20 px, a 14 px icon) in its trail, each with a verb label that shows as a tooltip. Never text buttons in a row.
3. **A list row is a label and a subtext.** ListRow `two`: one line of text-field in text, one line of text-small in text-3. Nothing else in the middle: no chips, sections, labels or explanations.
4. **States show as marks.** A row's state is a small mark on its lead icon (a check in tone-good, a Spinner in tone-work, an alert in danger). Its reason, when it has one, is the subtext. A StateBadge is for a state that stands alone in a reader or header.
5. **Switches, not checkboxes.** A setting that is on or off is a Toggle at the end of a SettingRow.
6. **One page header.** A list page opens with a PageHeader (52 px, a 16 px title, a count, small actions at the right) and no subtitle.
7. **Lists and readers.** A page of records is a ListReaderLayout: the list on the left at most 460 px, the reader on the right in a 760 px column.
8. **A list page is configured, not drawn.** It has a title, its items as a label and a subtext, one primary action and any secondary actions in the header, optionally a context menu opened from a vertical ellipsis IconButton in the header's right corner, and an empty state with the same actions. Every list page draws these one way.
9. **Layouts add no padding.** Content sits flush with the layout's edges; content that wants space brings its own padding.
10. **Use the library.** Every control and surface is a library part; a design never restyles one for one page.

## Colour

Tokens are in two themes, Light and Dark; the app switches with a `.dark` class. Use the token, never its value.

- **Grounds:** bg (the page), side (the sidebar), raised (cards, menus, dialogs, tooltips), bg-2, chip, code-bg.
- **Interaction fills:** hover under the pointer, sel for selected rows, pressed buttons and the active menu item.
- **Lines:** line is the hairline between rows and under headers; border-2 outlines controls and floating panels; border-3 is the strong border of text fields and the off Toggle; border is the default.
- **Text:** text, text-2 (secondary, ghost buttons, menu items), text-3 (subtexts, icons at rest, hints), text-4 (placeholders, quiet states).
- **Brand:** brand fills the one primary action and the on Toggle; on-brand is its text. It is near black in light and near white in dark, never a hue.
- **State:** tone-good, tone-warn, tone-work (busy), danger, paused, and the agent status colours. Colour supports a word or a mark; it never carries the meaning alone.
- **Terminal:** term, term-text, term-dim, term-out, term-error stay dark in both themes.

The shadcn names in app.css (background, foreground, card, primary, sidebar and the rest) only map onto these tokens and are left out here.

## Type

- The stack is `'Geist', -apple-system, 'Segoe UI', system-ui, sans-serif` and `'Geist Mono', ui-monospace, 'SF Mono', Menlo, monospace`. The app loads no Geist font file, so people see their system face (San Francisco on a Mac). Designs keep the same stack and load no font.
- The page default is text-body, 13 px at line height 1.45, ligatures off, antialiased.
- Sizes: stat 24, reader 17, title 16, empty 14, card 13.5, body 13, field 12.5, small 12, badge 11.5, meta 11, group 10.5 px. Each is a `--text-*` variable.
- Weights: 400 for text, 500 for section titles and empty-state titles, 600 for page and dialog titles and GroupLabels.
- GroupLabel: text-group, weight 600, letter spacing .06em, uppercase, text-3.
- Numbers that line up use tabular figures.

## Shape and space

- Radii: badge 4, seg 5, control 6 (IconButton, menu item, tooltip), button 7, field 8 (text field, NoteBox), menu 9, bubble 10, card 12 (Card, Dialog), composer 14.
- Spacing follows Tailwind's 4 px step: 4, 6, 8, 10, 12, 14, 16 px. The page inset is 16 px.
- Elevation: shadow-pop under menus, popovers, toasts and tooltips; shadow-window under dialogs and windows. Nothing else casts a shadow.
- Focus: every control shows a 2 px ring in the focus colour, offset 1 to 2 px.
- Motion: hover 120 ms, pop 180 ms, view 240 ms on `cubic-bezier(0.2, 0, 0, 1)`. Under reduced motion nothing moves; the spinner slows to one turn per 3 s.

## Icons

72 hand-drawn icons in a 16 × 16 box with a 1.4 stroke in the current colour, at 13 (sm), 14 (md) or 16 (lg) px. The Icon component lists every name. An icon never names a control on its own: the IconButton's label does.

## Components

Each component card shows the component in light and dark side by side at its true size. The previews are static renditions hand-written from the Vue source named in each guideline, styled by `components/bundle.css`, which translates the components' Tailwind classes class by class.

- **Actions:** Button, IconButton (with Tooltip), Toggle (with SettingRow), Menu.
- **Lists:** ListRow (with NameBlock).
- **Labels:** Chip, StateBadge, ToneLabel.
- **Feedback:** Spinner, NoteBox, EmptyState.
- **Layout:** PageHeader, TitledSection, ListReaderLayout, Dialog.
- **Foundations:** Icon, SwitchCase.

## Not synced

- No live component bundle: the library is Vue, and the previews are static renditions.
- The shadcn alias variables and the z-index ladder of app.css are not tokens here.
- ToneLabel asks for a `text-caption` size that app.css does not define; the label takes the size around it.
- No logo or font files: the app ships none.
