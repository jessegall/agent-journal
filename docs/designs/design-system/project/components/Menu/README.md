Menu is a button that opens a list of actions: the 28 px trigger shows dots-vertical by default.

## Use

- Use a Menu for a record's less common actions once its row or header already shows the common ones as IconButtons.
- The panel is raised, border-2, 9 px radius, 6 px padding, shadow-pop, 220 to 330 px wide, 4 px under its trigger, aligned right by default.
- A MenuItem is padding 6 × 8, 6 px radius, gap 9 px, text-small in text-2, a 14 px icon in the leading slot, an optional subline under the label. Hover fills with hover; the keyboard-active item fills with sel and a 2 px inset focus ring. A ticked item ends in the tick icon; a pending item ends in a Spinner; a disabled one is at opacity .45.
- MenuGroup titles a run with a GroupLabel (text-group, 600, .06em, uppercase, text-3). MenuSeparator is 1 px of line with 4 px above and below.
- Keys: Enter, Space or Down open on the first item, Up on the last, the arrows wrap, typing jumps, Escape closes with focus back on the trigger.

Hand-written from resources/js/components/library/Menu.vue, MenuItem.vue, MenuGroup.vue, MenuSeparator.vue, GroupLabel.vue.
