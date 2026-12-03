Dialog is a modal window over a scrim: a header, an optional description, a body that scrolls, and a footer.

## Use

- The panel is raised, border-2, 12 px radius, shadow-window, at most 460 px (sm), 540 px (md, the default) or 560 px (lg) wide, and at most the window height less 96 px.
- Header: 48 px, padding 0 8 0 16, a line below, the title in text-body weight 600 on one line, and a close IconButton without a tooltip.
- Description: text-small text-2, 12 px from the header, 16 px at the sides.
- Body: padding 14 × 16, scrolls on its own; `flush` removes the padding.
- Footer: a line above, padding 10 12 10 16, Cancel (ghost) then the primary action at the right, 8 px apart; secondary actions on the left. Footer buttons are md.
- It opens with a 180 ms rise and fade, traps focus, closes on Escape and on the scrim, and returns focus. `mobileSheet` turns it into a bottom sheet under 760 px.

Hand-written from resources/js/components/library/Dialog.vue, DialogPanel.vue, DialogHeader.vue, DialogTitle.vue, DialogBody.vue, DialogFooter.vue, Scrim.vue.
