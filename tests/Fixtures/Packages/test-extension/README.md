# Journal Test Extension

A small Composer package that shows how to add your own part to the journal: a page with notes, the newest note above
it, the notes beside every chat, other words and colours, and a journal without scripts. Copy it to start your own.

## Add a package

In your own copy of the journal's repository:

```sh
composer require journal/test-extension
```

```php
// config/journal.php
'domains' => [
    // …
    TestExtensionDomain::class,
],
```

```sh
npm run types:generate
git add -A && git commit -m "Add the test extension" && git push
```

The third step writes the routes and types of the package, which stand in Git. Updates and images are built from your
repository, so the package comes along.

## Make one

1. Copy this folder and give it a name of your own.
2. The package has the name of its domain: `acme/box-labels` holds `Domain\BoxLabels`, with the class `BoxLabelsDomain`.
   Change it in `composer.json` and in the namespaces.
3. Say in the domain class what the package brings, as `src/TestExtensionDomain.php` does.

Work on it from a folder on your own machine by naming that folder in the `composer.json` of the journal, and run
`composer update acme/box-labels` after each change:

```json
"repositories": [
    { "type": "path", "url": "../box-labels", "options": { "symlink": false } }
]
```

Keep `"symlink": false`: the build does not read a linked folder. An image cannot read a folder outside the journal, so
put the package in a repository before you build one.

## What a package can do

| | How |
|---|---|
| Add tables, records, commands, pages, menu items, tools, settings | the domain class, `src/TestExtensionDomain.php` |
| Change words | a file in `lang/en` with the same name as the journal's, with only the words that change |
| Add Vue files | `resources/js`, as in the journal's own domains |
| Change colours | `resources/css/journal.css` |
| Disable a domain, page, card, tool or listener | `disables:` in `#[Registers]`; a domain takes those that need it along |
| Replace the PHP of a page | a page of your own with the same `#[Route]`, and the journal's in `disables:` |
| Replace a Vue file | the same path under `replaces/`; import the journal's own to draw it inside yours |

- The line of the package stands below the domains whose words it changes.
- Settings > Domains switches the package off: its pages, menu and `disables:` stop. Its words, colours and replaced
  files stay until you take the package out.
- Other pages can link to a page you disable. Put one of your own at its address, so those links still work.
- A replaced file is yours to keep up to date with the journal's.

## Private packages

A package or your copy of the journal may be private on GitHub. Connect GitHub in the journal, under Integrations: updates
and images then use the account of an owner of the journal. That one account must be able to read both.

The first install has no journal yet, so it uses the GitHub command line tool. Sign in with `gh auth login`, then run:

```sh
curl -fsSL https://raw.githubusercontent.com/jessegall/agent-journal/version-6/install.sh | JOURNAL_REPOSITORY=https://github.com/acme/journal sh
```
