ListRow is one row of a list: a lead, a label with an optional subtext, and a trail of actions.

## Use

- **A list row is a label and a subtext.** The title is one line of text-field in text that ends in an ellipsis; the subline is one line of text-small in text-3. Put nothing else in the middle: no chips, no labels, no explanations.
- **States show as marks.** A row's state is a small mark on its lead icon (a check, a Spinner, an alert), not a word or a badge column. When the state needs a reason, the subline says it.
- **Row actions are icon buttons with tooltips**, sm, in the trail.
- `single`: padding 7 × 12, for a list of plain names. `two`: padding 8 × 12, with the subline. `grid`: 16 px lead, label, 84 px and 96 px columns that line up from row to row.
- Rows are separated by a 1 px line border below. Hover fills with hover; `selected` fills with sel; `dim` greys the title to text-3.
- A row that opens something is a button (or an Inertia Link inside it); in a listbox it is an option, and Up and Down move between rows.

Hand-written from resources/js/components/library/ListRow.vue, NameBlock.vue.
