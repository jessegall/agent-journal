# Let the journal write it

Much of an extension follows from the rest: the lines above a model, its resource, the types your Vue files use. The
journal writes that for you. It also has a writer for most of what [its checks](testing.md#check-one-extension)
find. So write the part that only you can know, and leave the rest to these commands.

## What follows from your code

```sh
docker compose exec app composer extension:generate -- acme/box-labels
```

| It writes | From |
|---|---|
| the lines `@property` and `@method` above a model | its table and its scopes |
| `src/Resources` | the columns of each model |
| `src/Models/Concerns/Api`, such as `getLine()` and `createLine()` | the relations of each model |
| the types for your Vue files | the classes of your pages |

Run it after a new column, a new relation, a new scope or a new value on a page.

- **Leave what it writes as it is.** A class with `#[Generated]` is made anew each time, so change the model instead. Put
  the files in your commit.
- **It reads the database**, so run your migrations first.
- **Did you change what `create()` of a [child](records.md#records-inside-a-record) takes?** Run it again. Until then
  everything that makes such a child fails with a `TypeError`.

## What a check finds

`composer extension:check` tells you which rule a line breaks, and mostly the name of the writer that repairs it. Look
first at what it would change, then let it:

```sh
docker compose exec app php tools/refactor array-lines --package=acme/box-labels
docker compose exec app php tools/refactor array-lines --package=acme/box-labels --apply
```

- **You can name several at once**, with a space between them.
- **A writer that changes the code goes before one that changes only its layout.** Are two of them refused together? Then
  run them apart: first those that change calls, types and classes, then those for comments, blank lines and order.
- **Read the difference before you keep it.** What a writer is not sure of, it leaves alone and names, and you repair that
  by hand.
- Do you want to know which writers there are? Give a name that does not exist, and the answer lists them all.

## What it never writes

What your record is called, what may be changed, what is refused, and every text somebody reads. Those are yours.
