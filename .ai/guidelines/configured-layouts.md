# Layouts and components are filled by configuration

A layout or a library component takes its content as configuration: props and plain objects that say what to show. A slot is only for the part one use needs to draw differently.

- Pass what a layout shows as props or configuration objects, never as markup a page writes itself: a title, a list of items, an empty state (icon, title, text), actions (label, variant and the route or handler each runs).
- A slot is for a customisation the configuration cannot say, such as a list item that draws differently on one page (the Projects page's rows). Without that slot the layout draws its default.
- The list page layout takes:
  - a title;
  - its items, drawn by default as a label and a subtext, or through an item slot when a page needs its own row;
  - one primary action and any secondary actions in the header;
  - optionally a context menu, opened from a vertical ellipsis icon button in the right corner of the header;
  - its empty state, with the same actions.
- A page configures its layout and fills only what differs: the content of its reader, and its item slot when it has one. It never draws its own header buttons, empty state or default rows.
- A layout adds no padding around the content it holds: content sits flush with the layout's edges, so nothing needs a negative margin. Content that wants space adds its own padding.
- A layout draws every action, empty state and row one way, so the same kind of action looks the same on every page.
