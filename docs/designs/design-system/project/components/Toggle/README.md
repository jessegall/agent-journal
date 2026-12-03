Toggle is the on and off switch: a 32 × 20 track with a 14 px knob 3 px from every edge.

## Use

- **Switches, never checkboxes, for on and off settings.** A setting that is on or off is a Toggle at the end of a SettingRow; a checkbox is only for picking items out of a list.
- On: the brand track with an on-brand knob. Off: the border-3 track with a bg knob. Disabled: opacity .45.
- It is a button with role switch, so Space and Enter flip it. Its label goes on aria-label; the SettingRow's title says the same thing to sighted users.
- A setting row: SettingGroup is a plain Card (bg, line border, 12 px radius, no padding); each SettingRow is padding 12 × 14 with a line between rows, a text-body title with an optional text-small text-3 hint on the left, and the control on the right.
- Given a `name` it sends 1 or 0 in a plain form submit.

Hand-written from resources/js/components/library/Toggle.vue, SettingGroup.vue, SettingRow.vue.
