ToneLabel is a short state word in its tone, shared by the dock's cards and the pages.

## Use

- Tones: neutral and note (chip fill, text-2), good, warn, danger (coloured text only), muted (text-4). The tone only colours the word, so the state stays readable without it.
- 6 px radius, 0 6 px padding.
- Its class asks for `text-caption`, which resources/css/app.css does not define, so it takes the size of the text around it. A worker should add the size or switch it to text-badge.

Hand-written from resources/js/components/library/ToneLabel.vue.
