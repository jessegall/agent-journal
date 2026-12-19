# The server owns every menu

What a menu offers, its labels, icons, groups and the forms it opens, comes from PHP as `MenuData`. The frontend draws
it with the shared parts and runs each item through a registry of executors; no Vue file holds a menu's label or
decides which command an item runs.

## A right click anywhere opens the journal's menu

- A right click, a long press or the Menu key never shows the browser's menu. A text field, or selected text, opens the
  core `TextMenu` (cut, copy, paste, select all). A marked element opens its own menu with the open page's menu below it.
  Anywhere else the open page's menu opens: the core `PageMenu`, read when it opens.
- A page adds to its own menu by overriding `menuGroups()` and `menuForms()` of its page object, such as its new records,
  views and filters; the list and gallery layouts already do. Search is added to every page's menu by `PageMenu`.

## A domain adds a menu

- Write one class that implements `App\Http\Menus\Contracts\ContextMenu` with a `KEY` constant, such as
  `Domain\Chat\Http\Menus\MessageMenu` with `chat.message`. A menu read when it opens also implements `LazyMenu`:
  `open(MenuRequest)` returns the menu, or none when its subject is gone. Never throw for that.
- Name the class in the domain class's `contextMenus()` (`ContextMenuProvider`).
- The data the page sends carries the menu as a `MenuReferenceData::to(MessageMenu::class, $message->id)` by implementing `App\Http\Menus\Contracts\Contextual`. The
  shared parts read that mark: a list row and a reader do it themselves.
- An element of your own marks itself with `data-context-menu="<key>/<subject>"`. A mounted component that lends
  something to its menu, such as a message that writes its reply in its own chat, binds itself with
  `useMenuTarget(() => ({ key, subject, capabilities }))` from `@shared/useContextMenu` and puts the mark it gives back on
  its element.
- Beside a link or a control, the visible way into the menu is `ItemMenuButton`, named after its subject.

## A domain adds to another owner's menu

- Write a class that implements `App\Http\Menus\Contracts\MenuExtension`: `menuKey()` names the menu, such as `record`
  for every record's menu, and `addTo(MenuData, MenuRequest)` gives the menu with its items. Name it in the domain
  class's `menuExtensions()` (`MenuExtensionProvider`). It is the one way, for a record's menu too.
- Add with `MenuData::withGroup` or `withForm`: they put the new group before the delete, so Delete stays last.
- The registry adds them once to a menu read when it opens, and the reader's menu gets them the same way. A domain that
  is off adds nothing.

## A domain adds an action

- Write a class that extends `App\Http\Menus\Actions\MenuActionData` with its `TYPENAME`, such as
  `ReplyToMessageMenuActionData` with `chat.reply`, then run `composer types:generate`.
- Give it one executor in the domain's `resources/js/menuActions.ts`: its default export keyed by `TYPENAME`, each
  `execute` taking the action's generated type. It reads what the component lends with `context.binding.require(...)`.
- A page action and a text to copy are core actions already: `PageMenuActionData` and `CopyTextMenuActionData`.

## The checks

- `MenuActionParityValidator` fails on an action without its executor, an executor without its action, one that takes
  another type, and a type that stands twice.
- `ContextMenuKeysValidator` fails on a key a component binds that no menu declares, and on two menus with one key.
- `ContextualDataValidator` fails on a class with a `contextMenu` property that does not implement `Contextual`.
