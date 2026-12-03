# Pages are configured by the backend

What a page shows comes from the server as typed data: its texts, its rows, its actions and the configuration of its
layout. The frontend draws that data through layouts and shared components, and writes only what truly has to be
drawn by hand.

## The backend says what is shown

- Every text a page shows comes from the backend: titles, labels, row lines, empty states, notices, button and menu
  labels. The frontend holds no hard-coded wording, only layout and drawing.
- A layout's configuration is a typed Data value the page object sends: its title, its rows, its actions, its empty
  state, its search, its filters, its views and its pager. The Vue page passes it on whole (`v-bind`), never builds
  it again.
- An action is data too: its label, its icon, and what it does, a route it visits (with its method) or the name of
  a dialog the page holds. Options behind a caret and a menu behind the ellipsis are lists of the same actions.
- A layout adds no padding around the content it holds: content sits flush with the layout's edges. Content that wants
  space adds its own padding.
- A layout draws every action, empty state and row one way, so the same kind of action looks the same on every page.

## A list page is a ListPage

`App\Http\Pages\ListPage\ListPage` is the page object every list page extends. It carries what
`resources/js/layouts/ListPageLayout.vue` draws: the title and count, the rows (`ListPageRowData`: key, label,
line under it, address, icon and state mark), the selected row, the list's address, the actions
(`PageActionSetData`: one primary, secondary ones, a menu), the empty state and the reader start
(`PageNoticeData`), and when the page has them, its search, filters, views, pager, a note above the rows and a Show
more.

A page extends it and fills in its data; nothing more:

```php
#[TypeScript]
final class RulesPage extends ListPage
{
    public function __construct(
        #[Resolver(RuleListResolver::class)]
        public readonly RuleList $rules,
        #[Resolver(RuleReaderResolver::class)]
        public readonly ?RuleView $selected,
    ) {
        parent::__construct(
            title: 'Rules',
            rows: $rules->rows(),
            selectedKey: $selected?->id,
            actions: PageActionSetData::none(),
            empty: PageNoticeData::make('rules', 'No rules yet', 'A rule holds for every agent until it is removed.'),
            start: PageNoticeData::make('rules', 'Rules', 'Choose a rule to read it.'),
            search: ListPageSearchData::make('Search rules', $rules->words, parameter: 'q'),
            pager: $rules->pager(),
        );
    }
}
```

A page whose rows draw differently names its own row component by overriding `rowComponent()`, which returns null
for the layout's default row. The name is the component's path from its owner's `resources/js` folder, without
`.vue`: a domain never writes `domain/<Domain>/...`, the journal prefixes the page's own domain, and core names its
components from `resources/js`. The frontend finds the component among its owner's files, as it finds pages.

```php
final class DocumentsPage extends ListPage
{
    protected function rowComponent(): ?string
    {
        return 'pages/documents/partials/DocumentRow';
    }
}
```

The Vue page then only passes the page on and fills what is its own, the reader:

```vue
<script setup lang="ts">
const page = defineProps<RulesPage>();
</script>

<template>
    <ListPageLayout v-bind="page">
        <template v-if="page.selected" #reader><RuleReader :rule="page.selected" /></template>
    </ListPageLayout>
</template>
```

## What stays in the frontend

- A component is written only for what data cannot say: a row that draws differently (named by `rowComponent()`),
  the content of the reader, a dialog's form. It takes its texts from the data it is given.
- A slot of a layout is for such a part only. A page never draws its own header, actions, empty state, search,
  filters, views, pager or default rows: `ListPageArchitectureTest` fails on a page that does.
