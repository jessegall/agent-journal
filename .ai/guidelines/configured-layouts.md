# Pages are configured by the backend

What a page shows comes from the server as typed data: its texts, its items, its actions and the configuration of its
layout. The frontend draws that data through layouts and shared components, and writes only what truly has to be
drawn by hand.

## The backend says what is shown

- Every text a page shows comes from the backend: titles, labels, item lines, empty states, notices, button, menu and
  form labels. A layout and a page drawn on the list page layout hold no wording of their own;
  `PageTextValidator` fails on one that does. A component (a page's partial, a reader, an item
  component) may still look up its own words by their key.
- A layout's configuration is a typed Data value the page object sends. The Vue page passes it on whole, never builds
  it again.
- An action is data: its label, its icon, and what it does: a route it visits, or the dialog it opens,
  filled in by hand or drafted by an agent (`PageActionData::visit`, `::dialog`, `::draft`). Options behind a caret
  and a menu behind the ellipsis are lists of the same actions.
- An element around a slot for a page or for content never has padding, in a layout, a page and a shared frame such as a
  dialog, a sheet, a tab or a reader: the content brings its own, so it can reach the edge and line up with what is beside
  it. Nothing undoes a padding with a negative margin. Only a header or footer bar, and a part that draws one thing around
  a label or a sentence, such as a button, a field or a note, has padding (`PaddedSlotValidator`).
- A layout draws every action, empty state and item one way.

## Pages of one kind extend one base page

- Pages that share a layout are one kind, and every page of a kind extends that kind's base page object. The base
  sends the layout's configuration as computed props, each a top-level lazy prop that loads alone, so a reload builds
  only what changed; a page names only what is its own, through the base's methods, and never repeats a field another
  page of its kind also sends.
- A new kind of page gets its base page object and its layout in the same change as its first page, never a page that
  sets the frame's texts itself.
- A kind's base page object and the Vue layout that draws it share one name. The kinds today: a list page extends
  `ListPageLayout` and is drawn by `ListPageLayout.vue`; a gallery page extends `GalleryPageLayout` and is drawn by
  `GalleryPageLayout.vue`; a setup step extends `SetupStepPageLayout` and is drawn by `SetupStepPageLayout.vue`.
- Every abstract page object is a layout and its name ends in `Layout`, a section's own base too (`AgentsPageLayout`,
  `SettingsPageLayout`), and it lives in `app/Http/Layouts` or a domain's `src/Http/Layouts`; only the root
  `PageObject` does not. `PageLayoutNameValidator` fails on one that does not.
- `PageLayoutBaseValidator` fails on a Vue page that draws a kind's layout while its page object does not extend that
  kind's base. A new kind adds its layout and base to the rule's map.

## A setup step is a SetupStepPageLayout

`App\Http\Layouts\Setups\SetupStepPageLayout` is the page object every setup step extends; it sends a `header` (the
setup's name, its dots and Skip) and one computed `layout` (`SetupStepLayoutData`) that
`resources/js/layouts/SetupStepPageLayout.vue` draws: the title, the line, the option cards, the step's own content in the
default slot, Back and the way on.

- The stages of a setup stand in one list, `SetupRegistry`: each with the route it starts at and the routes of the pages
  that belong to it. The dots, Back, Skip, the next stage and the side a page slides in from follow from it. No page, route
  or middleware names the number of a stage.
- `title()` and `line()`: the step's heading and the line under it.
- `back()`: the address Back goes to, `stageBefore()` or another page of the same stage, or none. `stageAfter()` is the
  address of the next stage.
- `primary()`: a `SetupActionData` with its label, or none; the page acts on it itself.
- `options()`: one `SetupOptionData` card per way on. A card with an address goes there; the page acts on any other.
- `isCentred()` for a greeting or a last step, `isWide()` for a step with a long command.
- A domain offers its own way to connect a project with a `SetupOption`, named in its domain class's `setupOptions()`
  (`SetupOptionProvider`); the page that shows them names no domain.
- A step that waits for something goes on by itself once (`visitWhen`) and keeps a Continue link to the same address.

## A dialog can have an address

- A dialog of several steps gives each step its own page, so each step keeps an address, a page test and its props.
  Such a page extends `DialogPageLayout`: its title, the component of its body, where Close goes when it was opened on
  its own (`closeHref()`), and the values the page behind it is opened with when it closes (`closeValues()`). It is drawn
  by `dialog/Index`, over the page it was opened from, which the shell keeps as it was: the same steps open over any
  page, and closing goes back to it. A part inside the body closes the dialog with `dialogPageClose()` from
  `@shared/dialogPage`.
- Adding a project is such a dialog: `/projects/add` and every step page extend `AddProjectStepPageLayout` or
  `DialogPageLayout`. A domain that offers a way to connect a project gives its `SetupOption` a `dialogOption()` card,
  and a `projectListChoice()` when a list of projects to start in should offer it. The setup and the dialog draw a step with the
  same step component on `SetupStepBody`; the setup page puts it in the `step` slot of its layout. A form of a step
  sends the address it goes on to as `next` (`HasNextAddress`), so one controller serves both.
- A dialog is named by its class, never by a text: `DialogReference::to(CreateTaskCommand::class)` for the form of a
  command, `DialogReference::to(self::class)` for a dialog a class of its own makes, and `->for($storage->id)` where a page
  has one for each record. The action, the form and the `PageDialogData` hold that same reference. A value sent to a page never points to a dialog, a component, a form or a
  menu by a text (`ReferenceStringValidator`); an address stays a text and an icon a case.

## A dialog reads its value when it opens

- A dialog that shows a value read only when it opens is `ReadingDialog`: it reads the page's prop with a partial
  reload, waits, shows what went wrong with Try again, and then its content. It sends the record it shows as `record`,
  which the resolver reads through `DialogRecordRequest`, so the server reads only that one record.

## A list page is a ListPageLayout

`App\Http\Layouts\ListPageLayout` is the page object every list page extends; it sends the computed props that
`resources/js/layouts/ListPageLayout.vue` draws: `results` (one page of items and its pager), `frame` (title, notices,
actions and the components it names), `landing` (what stands beside the list while no record is open), `filters` and
`selectedKey`. Paging reloads `results` alone. A page names what it
lists and how; the base pages the query in the database, and makes items of only the one page it fetched.

- `query()`: every record the page may list, in its order, as a `ListSource`: `new ListQuery(...)` of the domain's own
  models, or `new FinishedPage(...)` of one page another domain's API gave.
- The items: a listed model implements `ListedRecord` (`toListItem()`: key, label, line, address, icon, state mark),
  and the base makes the items of the one page it fetched. The model never builds the item itself: `toListItem()` is
  `return AgentListItemData::from($this);`, and the domain's `AgentListItemData extends ListPageItemData` builds it in
  its magic `fromAgent(Agent $agent)` (`RecordDataValidator`, `php tools/refactor record-data --apply`). A page that lists a model its own way, such as Chat listing
  inboxes as chats, overrides `itemOf()`. An item component's data extends `ListPageItemData`.
- Open pages follow their records. A listed or readable record names the event groups that change what it shows as its
  reload signals, in one attribute on its class: `#[ReloadSignal(TaskEvent::class)]`. Its list and its reader are read
  again after each of them, and a record card and a project choice source name theirs the same way. The signals are a
  fixed list: no method returns them (`ReloadSignalMethodValidator`, `php tools/refactor reload-signals --apply`). A page
  whose records come from another domain's API, or that lists them its own way, names them in `resultReloadSignals()`.
- The search is a scope of the listed model that keeps the records holding the words; a page that searches more than the
  model's own words names its own in `searchScope()`.
- `filterType()`: the enum of the list's filters, which implements `ListFilter`: its `label()`, and its `filter()`, which
  narrows the query. Its first case shows when none is chosen, and its link carries no filter.
- `title()`, `emptyNotice()`, `actions()`, `views()`, `note()`, `listHref()`, `selectedRecordKey()`, `creationForms()`.
- `landing()`, with its `ways()`, `wayLine()`, `landingLine()` and `landingSections()`: what stands beside the list while
  none of its records is open.
- `pendingAction()` with `pendingActionReloadSignals()`: an action that shows only while there is something to do with it, such as
  Publish to 2 agents. It is one live prop beside the page's own actions, read again after each of those events.
- `isListHidden()`: whether an open record takes the whole page, for content that needs the width, such as an editor. The
  list is then gone, and the record's reader shows the way back, from the prop `back` the layout gives it.
- `itemComponent()`: none for the default item, or the path of the page's own item component from its owner's
  `resources/js` folder, without `.vue`. A domain never writes `domain/<Domain>/...`: the journal prefixes the page's
  own domain, and core names its components from `resources/js`.

```php
/**
 * Every rule, newest number first: the list every rule page shows.
 *
 * @extends ListPageLayout<Rule>
 */
abstract class RulesPageLayout extends ListPageLayout
{
    #[Override]
    final public function title(): string
    {
        return __('rules.title');
    }

    #[Override]
    final protected function query(): ListSource
    {
        return new ListQuery(Rule::query()->newestNumberFirst());
    }

    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Lines,
            'title' => __('rules.empty_notice.title'),
            'text' => __('rules.empty_notice.text'),
        ]);
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('rules.index');
    }
}

/**
 * The list of rules alone.
 */
#[TypeScript]
#[Route('/rules', 'rules.index')]
final class RulesIndexPage extends RulesPageLayout {}
```

## A gallery page is a GalleryPageLayout

`App\Http\Layouts\GalleryPageLayout` is a list page whose items are tiles: a page names `tileOf()` in place of
`itemOf()`, giving a `GalleryTileData` (an item with the `FilePreviewData` thumbnail of its file). It renders
`gallery/Index`, which `resources/js/layouts/GalleryPageLayout.vue` draws on `ListPageLayout.vue`: the tiles in a
`TileGrid`, or the plain rows while the viewer chooses the list (kept in the browser), and the record a tile opens beside
the grid, given the way back to the grid as its `close` prop. A file's preview is `FilePreviewData::of()`, from a model
that implements `PreviewableFile`; the library's `FilePreview` draws it by its `FilePreviewType`.

## A page about one record is a child screen

A list page is abstract, and every address it has is a page class of its own that extends it: the list alone, one
record beside the list, and each tab of that record. Nothing picks what it shows from a value: a section, tab, view or
shown record has its own route and its own class, and only a list's search words, filter and page number stay query
values.

- A page that holds child screens is an abstract layout, and each child is a final class that extends it and implements
  `App\Http\Screens\Contracts\ChildScreen`: `key()` (also its part of the address), `label()`, `icon()`, `route()` (the route's name) and
  `position()`. A chat with a panel is `ChatPanelPageLayout`; `ChatActivityPage` is its Activity panel at
  `/chats/{inbox}/activity`, and `ChatShowPage` is the chat alone.
- A domain with pages implements `ScreenProvider` and lists every page and child screen it has in `screens()`, a plain
  list (`[ChatShowPage::class, ChatActivityPage::class]`); the journal's own pages stand in `CoreScreenProvider`. The engine
  gives each listed page its route, behind the routes of the controllers; a routes file names controllers only
  (`PageRouteValidator`, `php tools/refactor page-routes --apply`). Of two pages whose addresses both fit, the first
  listed opens.
- A page carries its own address: `#[Route('/tasks/{task}', 'tasks.show')]` on its class, with its middleware as a list
  in third place when it has any. A domain's pages are always behind a sign-in; a page of the journal itself names `auth`.
- A child screen carries no `#[Route]`: its address is that of its parent page and its own `key()`. The layout it extends
  names that page with `#[ParentPage(ChatShowPage::class)]`, so nothing else names the parent, and no child writes an
  address of its own (`ChildPageRouteValidator`). A child whose address is not its tab's key, as it shares a tab with a
  sibling or holds a record of its own, names its path and its route with `#[ChildAddress('chat/{inbox}', 'scripts.chat.show')]`. A
  page that its own layout names as the parent keeps its `#[Route]`, also when it is a tab itself. A child that opens under a sibling's tab implements `SharedTab`. Any domain may add a child to another domain's page that way; the parent never
  names its children, and reads them from `ChildScreenRegistry::childrenOf()`, by their position.
- Child pages that show beside a page are drawn by the one shared `PagePanelLayout`: the page, a splitter, and the panel
  with a tab per child screen, the place for the open page's view options (`PanelViewMenu`) and a close. The server sends it
  as `PagePanelData`, with the tabs from `ChildScreenRegistry::tabsOf()`; each child screen brings its `icon()`. No page or
  component draws tabs that open pages (`PageTabsValidator`).
- A page that shows a chat says with `panels()` which child screens open beside it, and the menu of the chat's agent lists
  exactly those. A page without room for them gives none. Nothing asks which page it is.
- A panel beside an editor works the same way: `ScriptPanelPageLayout` sends what every panel needs and the open page's
  component, and its child screens are the Check and Test panels of Scripts and the Chat panel, which the Chat domain adds.
  Scripts names no chat.
- A chat is shown in any page that uses `HasConversation` and names `ChatConversation` as its component, its address
  naming the inbox. What such a chat is about is its link to a record, which its agent reads above each message.
- A child's own content is one more prop with its own resolver, read only on that child's page; the parent sends the
  children's addresses, and the frontend visits one to open or switch it and the parent's own address to close it.
- Each record a page addresses has its own named form request on the `RecordRequest` base: `ProjectRequest` names its
  route value once (`routeParameter()`), gives the one id read (`recordId()`) and the record itself (`record()`, typed as its model), read through
  the model's own query (never the domain's API) and answered as not found when it does not exist. A page and its resolvers take the request with
  `#[Hidden, FromContainer(ProjectRequest::class)]` and never read the route themselves. A request reads optional input
  only through `ParsesOptionalInput` (`optionalString`, `optionalInteger`), never a `filled()` guard.

```php
final class ProjectRequest extends RecordRequest
{
    #[Override]
    public function record(): Project
    {
        return Project::query()->findOrFail($this->recordId());
    }

    #[Override]
    protected function routeParameter(): string
    {
        return 'project';
    }
}
```
- A record that shows in the library's record reader implements `ReadableRecord`: `toRecordReader()` is
  `return AgentReaderData::from($this);`, and the domain's `AgentReaderData extends RecordReaderData` builds the
  reader with `RecordReaderData`'s builder in its magic `fromAgent(Agent $agent)`; a show page fills its reader with `#[RecordReader(<Model>Request::class)]`, uses
  `HasRecordReader`, and needs no resolver of its own.
- The page names the component for its slot with `slotComponent()` and the one below its tabs with `tabComponent`,
  as `relativeComponent('<path>')` from its owner's `resources/js` folder.

A list page has no Vue file of its own: `ListPageLayout` names the one shared page `list/Index`, which hands the page's other
props to the components the page names. The slot component draws the record and its tabs, and visits a tab's address when
it is chosen. A dialog that is more than a form is declared in `dialogs()` as a `PageDialogData`, its reference and its component,
and opens when an action holds its reference; it gets the page's props and emits `close`.

## What can be done with a record

- A record says once what can be done with it: its `<Model>ActionsData` holds its leading actions, the others and the forms
  they open. The menu of its list item and its reader both use it, so they always offer the same.
- A step its status allows is a case of an enum that implements `RecordAction`; `RecordActionsData::offered()` puts each at
  its place. An action that asks for nothing is `PageActionData::ofCommand()`, and one that cannot be undone asks first
  with `withConfirm()`. The delete is `withDelete()`: the last one, and it always asks.
- Every action runs through the page's one `PageActionHost`. A component hands it the action and never visits, posts or
  asks by itself.
- A form whose fields are the command's own values posts to `ReaderActionAddress`, for a new record without a record. A
  controller is written only when a form does more than run one command.

## What stays in the frontend

- A component is written only for what data cannot say: an item that draws differently (named by `itemComponent()`,
  such as a reminder's due time in the viewer's own time), the record beside the list and its tabs, a form's inputs.
- The slot beside the list is the one place a list page fills, with the component its page names. A page never draws its own header, actions, empty state, search,
  filters, views, pager, items or creation dialogs.
