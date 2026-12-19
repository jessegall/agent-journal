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
5. Otherwise it stays, named for what the caller wants.

A domain nobody asks anything of has an empty API.

## What always holds

- Another domain injects the contract (`Inboxes`), never the class behind it. A domain whose records others look up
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
