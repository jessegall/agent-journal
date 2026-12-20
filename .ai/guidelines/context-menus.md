# Menus

- The server owns every menu as `MenuData`: its items, words, icons, groups and forms. No Vue file holds a label of a menu or
  decides which command an item runs.
- A right click, a long press and the Menu key always open the journal's menu. A text field or chosen words open
  `TextMenu`, a marked element its own menu with the page's below it, and any other place `PageMenu`. A page adds to its own
  with `menuGroups()` and `menuForms()`.

## Adding to them

Each is a class among the extensions of its domain.

- **A menu**: a class marked `#[ContextMenu(self::KEY)]`, such as `MessageMenu`. One that is read when it opens implements `LazyMenu` and
  returns none when its subject is gone. The data a page sends implements `Contextual` and carries
  `MenuReferenceData::to(MessageMenu::class, $message->id)`.
- **Items in a menu of someone else**: a `MenuExtension` marked `#[ExtendsMenu('record')]`. Add with `withGroup` or `withForm`, so Delete
  stays last.
- **A new kind of action**: a class on `MenuActionData` with its `TYPENAME`, and one executor for it in the file `menuActions.ts` of the
  domain's scripts. Visiting a page and copying a text are there already.
- **An element of your own**: the mark `data-context-menu="<key>/<subject>"`, or `useMenuTarget(...)` when the component lends
  something to its menu.
