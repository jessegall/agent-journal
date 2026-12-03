IconButton is an action shown only as an icon, named by a required label that is both its aria-label and its tooltip.

## Use

- **Row actions are icon buttons with tooltips.** A ListRow's trail holds sm IconButtons (20 px), never text Buttons. The label says the action in a verb: "Check again", "Remove", "Reattach".
- Sizes: md 26 px with a 14 px icon (headers, toolbars), sm 20 px with a 14 px icon (rows), xs 18 px with a 13 px icon (dense spots). `dense` takes the 13 px icon at any size.
- At rest the icon is text-3; hover fills with hover and turns it text. `pressed` fills with sel for an on state.
- Turn the tooltip off (`:tooltip="false"`) only for an icon that says it all, such as the dialog's close.
- `haspopup` and `expanded` for a menu or dialog trigger; a `badge` slot for a count dot.

## Tooltip

The tooltip (Tooltip.vue) is a raised, border-2, 6 px radius label in text-small with shadow-pop, 6 px above the trigger (below near the top of the window). It shows after 300 ms on hover, at once on keyboard focus, hides on leave and Escape, and never holds a control's only name.

Hand-written from resources/js/components/library/IconButton.vue.
