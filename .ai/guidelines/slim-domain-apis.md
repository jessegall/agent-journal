# A domain's API exposes only what others need

An API is the few things another domain truly has to ask of this one, never a list of what the domain can do. Inboxes is
the worked example; its whole design is doc 396. A domain that is not rebuilt yet keeps its API until its own task.

```php
$chats = $inboxes->findMany($ids);
$inbox = $inboxes->findOrFail($id, InboxFilters::all()->withMembers());
$messages = $inboxes->findMessages(MessageFilters::inInbox($id)->last(20));
$answer = $inboxes->send($id, $body, $messageId, files: $file);
```

## What an API exposes

Check these questions in order for each method and stop at the first yes.

1. Does no other domain call it? It goes, or is never written. Tests that seeded through it dispatch the command.
2. Can the caller listen to an event of this domain, or use a link it already holds? The method goes.
3. Is it a find under another name, such as with one more condition? It becomes a filter of that find.
4. Does it do a step of something larger? The larger thing is the one method.
5. Does it serve one use case only, such as the members one controller needs? It goes, also when that caller exists: the
   caller makes it from the finds and their filters. An API holds only what a second caller would want exactly so.
6. Otherwise it stays, named for what the caller wants.

A domain nobody asks anything of has no API; write it with the first question another domain has.

## What always holds

- Another domain injects the contract `Contracts\InboxesApi`, never the class of the same name behind it. A domain whose records others look up
  extends `ResourceApi`: `find`, `findOrFail`, `exists`, `findMany` and `paginate`, and nothing that repeats them.
- `findMany` takes ids, one or a list, or one chain of filters.
- Filters are one immutable chain per kind of record: each step gives a new value, so a chain can be kept and gone on
  from. They name what is asked, never a column. A read without a bound is refused, and no ids gives no records.
- What comes back is detached: the facts that were asked for, without a model, a query or a relation behind it. Asking
  for a part that was not selected fails at once. An instruction gives back the record it made or changed, or nothing.
- An argument that may be left out takes the plain value, null or an Option.
- Input is checked once, where it comes in: a command's Data is made with its own `new(...)`, or from a request.
- Every record a command names is a target, also one of another domain, which is handed over as its detached value. The
  bus locks them in one order.
- A thing that always follows from a read belongs to the read: fetching messages as an actor opens them, and a list of
  headers does not.
- The domain itself uses its own models and commands, never its API.

## How one is built

Inboxes shows every piece; build the next one in this order.

1. **The contract**: an interface in the domain's `Contracts` with the name of the class it binds, `InboxesApi`. It extends
   `ResourceApi` when other domains look its records up, else `DomainApi`, and binds its class with
   `#[Bind(Inboxes\InboxesApi::class)]`. Tests and callers take it with `domain(InboxesApi::class)` or in their constructor.
2. **The class**: `InboxesApi`, named in the domain class's `api()`. Each method reads with the filters, or dispatches one
   command; nothing else.
3. **The records**: a small interface per record that extends `ApiRecord`, such as `MessageContract`. It names the facts
   others use and nothing more. The model's Resource implements it, so no second value is written.
   - A fact that is always there is a property; one that has to be asked for with a filter is a method that gives the plain
     value and throws `RelationNotSelected` when it was not asked for: `unreadCount(): int`, `hasAnswer(): bool`.
   - An `Option` stands only around a value that can truly be missing, never around a yes or no, a count or a list.
4. **The filters**: a class per record that extends `ResourceFilters`, such as `MessageFilters`. It starts with where to
   look (`inInbox($id)`, `acrossInboxes()`), each step calls a scope of the model, a step that loads something is named
   `with...`, and one that says how much to read is bounded. Write only the steps somebody uses.
5. **The Data of a command that the API fills**: it extends `CommandData` and has a `new(...)` that checks its rules, as
   `CreateMessageData::new($body, ...$files)`; a tool and a page make it with `::from($request)`
   (`CommandDataValidator`, `php tools/refactor command-data --apply`).
6. **What goes**: every method the six questions remove, with the commands, queries and tests only it used.

When an architecture rule refuses this shape, the rule is changed to fit it, never the shape to fit the rule.
