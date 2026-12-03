# Pages are configured by the backend

What a page shows comes from the server as typed data: its texts, its rows, its actions and the configuration of its
layout. The frontend draws that data through layouts and shared components, and writes only what truly has to be
drawn by hand.

## The backend says what is shown

- Every text a page shows comes from the backend: titles, labels, row lines, empty states, notices, button, menu and
  form labels. A layout and a page drawn on the list page layout hold no wording of their own;
  `tests/Architecture/PageTextsTest.php` fails on one that does. A component (a page's partial, a reader, a row
  component) may still hold its own words.
- A layout's configuration is a typed Data value the page object sends. The Vue page passes it on whole, never builds
  it again.
- An action is data: its label, its icon, and what it does: a route it visits, or the name of a dialog it opens,
  filled in by hand or drafted by an agent (`PageActionData::visit`, `::dialog`, `::draft`). Options behind a caret
  and a menu behind the ellipsis are lists of the same actions.
- A layout adds no padding around the content it holds, and draws every action, empty state and row one way.

## A list page is a ListPage

`App\Http\Pages\ListPage\ListPage` is the page object every list page extends; it sends one computed `layout`
(`ListPageLayoutData`) that `resources/js/layouts/ListPageLayout.vue` draws. A page names what it lists and how; the
base searches, filters and pages the query in the database, and makes rows of only the one page it fetched.

- `query()`: every row the page may list, in its order, as an Eloquent query. Rows the code holds in memory, such as
  the skills it ships, are an `ItemQuery`.
- `rowsOf(Collection $items)`: one page of items as `ListPageRowData` (key, label, line, address, icon, state mark),
  read together so a page reads what they show in one go. A row component's data extends `ListPageRowData`.
- `searchProvider()`: the class that narrows the query to the words searched for (`SearchProvider` for a database
  query, `ItemSearch` for an item query), named by class string; `searchLabel()` null searches only from outside.
- `filterType()`: the enum of the list's filters (`ListFilter` or `ItemFilter`); its case of value `''`, or else its
  first case, shows when none is chosen. A page whose filters are not a fixed set overrides `filters()`.
- `title()`, `emptyNotice()`, `startNotice()`, `actions()`, `views()`, `note()`, `selectedKey()`, `creationForms()`.
- `rowComponent()`: null for the default row, or the path of the page's own row component from its owner's
  `resources/js` folder, without `.vue`. A domain never writes `domain/<Domain>/...`: the journal prefixes the page's
  own domain, and core names its components from `resources/js`.

```php
/**
 * @extends ListPage<Rule>
 */
#[TypeScript]
final class RulesPage extends ListPage
{
    public function __construct(
        #[Hidden, FromContainer(Request::class)]
        public readonly Request $request,
        #[Hidden, FromContainer(RuleRepository::class)]
        public readonly RuleRepository $rules,
    ) {}

    protected function title(): string
    {
        return 'Rules';
    }

    protected function query(): Builder
    {
        return $this->rules->query();
    }

    protected function rowsOf(Collection $items): array
    {
        return array_values(array_map($this->rowOf(...), $items->all()));
    }

    protected function searchProvider(): string
    {
        return RuleListSearch::class;
    }

    protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Rules, 'No rules yet', 'A rule holds for every agent until it is removed.');
    }
}
```

The Vue page passes the layout on and fills only what is its own, the reader:

```vue
<script setup lang="ts">
defineProps<RulesPage>();
</script>

<template>
    <ListPageLayout :layout="layout" :is-reader-shown="Boolean(selected)">
        <template v-if="selected" #reader><RuleReader :rule="selected" /></template>
    </ListPageLayout>
</template>
```

## What stays in the frontend

- A component is written only for what data cannot say: a row that draws differently (named by `rowComponent()`,
  such as a reminder's due time in the viewer's own time), the content of the reader, a form's inputs.
- The reader is the one slot a list page fills. A page never draws its own header, actions, empty state, search,
  filters, views, pager, rows or creation dialogs.
