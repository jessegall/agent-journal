ListReaderLayout is the list-and-reader frame of the domain pages: a top slot, then a list beside a reader that scrolls on its own.

## Use

- The list column is `min(460px, 50%)` by default (`listWidth`) with a border on its right; the reader takes the rest, its column 760 px (`standard`), 720 px (`settings`) or full.
- In a narrow container (under Tailwind's @2xl, 672 px) the two stack, the list at most 45 % high, or only the side the page names shows, with a small Back Button to the list.
- The list holds ListRows; the reader holds the selected record. The top slot takes the PageHeader.

Hand-written from resources/js/components/library/ListReaderLayout.vue.
