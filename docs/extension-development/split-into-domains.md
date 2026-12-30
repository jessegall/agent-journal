# Split an extension into domains

One domain is enough for most extensions. Split when yours has subjects that each have their own records and pages, and
that you would explain one at a time: such as shelves, and the loans of the books on them.

For the user it stays one extension: one install, one switch, one row and page in the settings, one uninstall. Domains
show only as titles on that page, and as the chapters of its help.

[Journal Test Library](../../tests/Fixtures/Packages/test-library) is a small one with two domains.

## The layout

```text Folders
acme/library/
├── composer.json
├── src/LibraryExtension.php          the only class here
├── resources/js/exports/             icons and other Vue files of the whole extension
└── domain/
    ├── Shelves/
    │   ├── src/ShelvesDomain.php
    │   ├── lang/  database/  resources/  tests/
    └── Loans/
        ├── src/LoansDomain.php
        └── lang/  database/  resources/  tests/
```

| What | Its name |
|---|---|
| Package | `acme/library` |
| Extension class | `Library\LibraryExtension`, in `src/` |
| Domain class | `Library\Loans\LoansDomain`, in `domain/Loans/src/` |
| A domain of a test or a `dependencies()` | the class above |
| Tables, record types, tools, routes, text files | begin with the **extension**: `library_loans`, `library_loan` |
| Icons | `library:shelf`, from `resources/js/exports/icons/Shelf.vue` |

The vendor name is free. Write every name out in full.

The namespace is the name of your extension. Put your maker's name in front, `Acme\Library\`, when the plain name may be
a namespace of someone else; `php tools/refactor rename-extension Library 'Acme\Library' --package-folder=…` does that.
A namespace the journal or a library already has is refused. Keys, routes and tables come from the name alone, so a
journal refuses a second extension of the same name, whoever made it. A package that still starts with `Extension\` is brought over in one run, with the same name twice:

```sh
php tools/refactor rename-extension acme/library acme/library --apply
```

**`composer.json`**

```json
"autoload": {
    "psr-4": {
        "Library\\": "src/",
        "Library\\Shelves\\": "domain/Shelves/src/",
        "Library\\Loans\\": "domain/Loans/src/"
    }
}
```

## The extension class only names

```php
final class LibraryExtension implements Extension
{
    #[Override]
    public function title(): string
    {
        return __('library_shelves.extension.title');
    }

    #[Override]
    public function domains(): array
    {
        return [ShelvesDomain::class, LoansDomain::class];
    }
}
```

In your copy of the journal, `config/journal.php` lists **each domain class**, not the extension class: the journal
finds that one from the namespace of its domains. The title stands in the text file of one of the domains, as `src/`
has no texts. A journal that installs your extension with the button reads `domains()` and lists them itself.

## Between your domains

The borders between them are those of the journal: [Work with other domains](other-domains.md) holds between Shelves and
Loans as it holds between yours and Tasks.

- **A domain names what it stands on** in `dependencies()`. Loans requires Shelves. No two need each other.
- **It reaches into another only through what that one offers:** its `Contracts`, `Concerns`, `Data`, `Dto`, `Enums`,
  `Http/Layouts`, `Http/Requests`, `Http/Dialogs`, and its Vue `exports`.
- **What two domains share lives in the lowest one.** There is no place for the whole extension beside its domains: put a
  shared record in the domain the others require, and offer it there.
- **A lower domain that has to have something done by a higher one defines a contract**, and the higher one fills it in.

### A contract filled in the same step

Shelves does not know Loans, yet each new shelf gets a ledger. `ShelfOpening` is a contract of Shelves, Loans fills it
in, and the command that creates a shelf calls it in the same `#[Atomic]` step:

```php
foreach ($this->journal->extensions()->implementing(ShelfOpening::class)->make() as $opening) {
    $opening->open($actor, $shelf->id);
}
```

See [`CreateShelfHandler`](../../tests/Fixtures/Packages/test-library/domain/Shelves/src/Commands/CreateShelf/CreateShelfHandler.php).

## The rules

`composer extension:check` judges an extension by these:

1. An extension class only names its domains in `title()` and `domains()`, a written-out list. Nothing else stands in
   `src/`, and each folder under `domain/` is one of them.
2. A domain reaches another, also of the same extension, only through what it offers, and names it under
   `dependencies()`. No two need each other.
3. What two domains share lives in the lowest one.
4. Tables, record types and icons begin with the name of the extension and keep it, so a table keeps its name when it
   moves to another domain.
5. One switch, one install, one uninstall: never one for a domain.
6. Write names in full: `Organization`, never `Org`.
7. What it needs of the journal goes by a front door. A missing door is asked for, never worked around.
8. The journal never knows of an extension by name.
9. The namespace of an extension of several domains is its own name. A name the journal or a library has as the first
   part of a namespace is refused.

## Database and removal

- Migrations of all your domains run together, **in the order of their dates**, not domain by domain. Date a migration
  after those of the tables it needs.
- An uninstall drops the tables of all domains in **one statement**, so links between them do not get in the way.

## Split one that is already there

Move with the tools, never by hand. Preview, read the changes, then run again with `--apply`. Name the package with
`--package=<name>` or `--package-folder=<folder>`; `rename-extension` takes the old and the new name instead.

```sh
php tools/refactor move-classes --package=acme/library \
    'Domain\Library\Models\Loan' 'Library\Loans\Models\Loan' \
    --folder='Library\Loans\=domain/Loans/src/'
php tools/refactor rename-extension acme/old-name acme/library
```

- Move a domain at a time, the one the others stand on first.
- A test goes to `domain/<Domain>/tests` with its class. A migration stays where it is: once shipped it is never renamed.
- Move texts, Vue files and paths with `move-text-keys`, `move-frontend` and `replace-path`.
- Then run `composer extension:check`, and `composer extension:generate` when it says something generated is behind.
