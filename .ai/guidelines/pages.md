# Pages

## The server says what is shown

- A page is a small page object with its address, `#[Route('/tasks/{task}', 'tasks.show')]`, listed in the `pages` of its domain or
  in `App\CoreClasses`. The journal renders it, no controller does. The Vue file draws its typed values.
- Every text, action, empty state and configuration of a layout comes from the server. A layout and a page hold no words of
  their own; a component may look one up by its key.
- Every property of a page, a layout and the app context is in a closure, a plain text or number too: `ClosureLazy|T`, or an Inertia type
  given a closure. A value outside one is worked out on every `router.reload`, also when it is not sent. What a property holds may be plain.
  Building a page asks the database nothing: a live value whose events depend on what it shows gives them late, `DataResolver::liveReadOfLate`.
- A value is a property with its resolver, `#[DataResolver(TaskReader::class)]`: `ClosureLazy|T` is sent with the page, `OptionalProp|T` only
  when asked for, `DeferProp|T` after the page shows, and `LiveProp|T` is read again after the events it names, such as
  `reloadSignals: [TaskEvent::class]`.
- The TypeScript type of a page says what is there on its first load: only an `OptionalProp` and a `DeferProp` may be missing. A
  component takes every other value as it is, without `Required`, `!`, `??` or a `v-if` for a value that is always sent. Only a signed-in
  page has the shared values; the login and the setup read none.
- An event group whose events each happen in one record says so with `#[PlacedIn(Model::class, 'modelId')]`. A live value about
  one record has a resolver that implements `PlacedResolver`, and is then read again only when such a group changes in that record.
- A record names the event groups that change what it shows with `#[ReloadSignal(TaskEvent::class)]` on its model, for its list,
  its reader and its card.
- A page opened from another one sends only what it adds: the live values of the classes they share stay, while the part of the
  address those classes have is the same. So a value that says which page or tab is open is lazy, `ClosureLazy|T`, never live: a lazy one
  comes with every page, and a reload that does not name it never reads it.
- The record in an address is read through a request of its own on `RecordRequest`. A page never reads the route itself.
- Every form request that can be made carries `#[Scoped]`, so it is made, checked and its record looked up once for a request, however
  many classes ask for it.
- The steps above a page in its path come from `stepsAbove()`. No page draws a path or a way back of its own.

## Layouts

Pages of one kind extend one abstract layout, whose name ends in `Layout`, drawn by the Vue layout of the same name. A page names
only what is its own. Nothing asks which page it is.

- **`ListPageLayout`**: every list. It gives `query()`, `title()`, `listHref()`, `emptyNotice()`, `actions()`, `landing()`, and `filterType()` with an
  enum of filters. Its model implements `ListedRecord`. It has no Vue file of its own.
- **A record beside its list**: the model implements `ReadableRecord`, and the show page fills its reader with `#[RecordReader(...)]`.
- **`EditorPageLayout`** and `RecordEditorPageLayout`: the full page of one text, read and written in the same place. A
  panel that opens with the chosen words is marked `#[QuotePanel]`. Pictures and files of a text go through `TextFileDisk`.
- **`SetupStepPageLayout`**: a step of a setup. `SetupRegistry` holds the stages; no page names its number.
- **`SettingsPageLayout`**: a section of the settings, made of `SettingGroup`s with `SettingItem`s.

## One address per view

- A section, a tab, a panel and an open record each have a page class and an address of their own. Only search words, a filter
  and a page number are query values.
- A page inside another extends that page's layout and says what it is:
  `#[ChildScreen('activity', 'chats.activity', 'chat.pages.activity.label', Icon::Activity, 10)]`. The layout names its parent with
  `#[ParentPage(...)]`. The parent never names its children, so any domain may add one to another domain's page.
- `PagePanelLayout` draws children beside a page: the name of a single one, tabs from two on, the dots after them, the cross at the right.
- A page shows a chat with `HasConversation` and the component `ChatConversation`.

## Actions

- An action is a `PageActionData`: `visit`, `post`, `dialog`, `draft` or `ofCommand`. Every action runs through the one `PageActionHost`.
  Delete is `withDelete()`: the last one, and it asks first.
- What can be done with a record stands once, in its `<Model>ActionsData`. Its menu and its reader both use it.
- A form whose fields are the values of one command posts to that command. Write a controller only when a form does more.
- A controller redirects back through `PageActionResponder`, never with JSON. A refusal comes back as the page's errors.

## Dialogs

- A form is a `CreationFormData`, drawn by the shared creation dialog. A dialog that shows more is a class in the `Dialogs` folder
  of its owner's `Http`: it implements `PageDialog` for one value, or extends `DialogObject` and declares its values like a page.
- `#[DialogComponent(...)]` on the class names its component. `#[Dialog(...)]` on the layout, or on the model of the record it is
  about, says who opens it. An action opens it with `DialogReferenceData::to(...)` or `::about(..., $id)`.
- Its component stands in `OpenedDialog` and gives its body one of the fixed heights when it reads something. The way out and the
  one action stand in the footer, anything else at its left.
- A dialog of steps is one `StepDialog` class per step, in one frame. The buttons of a step stand in `StepButtons`, which puts them
  in the footer of a dialog and below the step on a page. Where a step goes on to is a `NextStepData`.
- A dialog is never part of an address, and reads only itself while it is open: `useDialog().reload(...)`.

## Inertia

The `inertia` skill has every API. What holds here:

- A page changes and reads data only through Inertia: a visit, a form, or `router.reload({ only, preserveErrors: true })`. JSON is for
  machine clients only.
- A link is `<Link>` with a generated route. A plain `<a>` goes to another site or a place on the same page.
- Local changes of a loaded value use `router.replaceProp`, `appendToProp` or `prependToProp`.
- A post from a page with open state passes `only` and `preserveState`.
- What has to happen on every visit is a small class in `useRouterMiddleware([...])` in `app.ts`. No component listens to the router.
- The `inertia` skill goes before `inertia-vue-development` where the two differ.
