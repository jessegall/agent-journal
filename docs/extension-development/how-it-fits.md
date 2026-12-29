# How it fits together

The journal is a web application where people and AI agents work together: they chat, keep tasks, write documents. It is
built with Laravel, Inertia and Vue, and it runs in Docker.

## The journal is made of domains

Each subject of the journal is a **domain**: Chat, Tasks, Documents, Notes. A domain is a folder with everything about
its subject: tables, records, pages, texts, and the tools agents use.

```text Folders
app/                 the engine: what every domain stands on
domain/Core/         Agents and Inboxes, which always run
domain/Chat/         one domain
domain/Tasks/        another one
config/journal.php   the list of the domains that run
```

One class stands for the whole domain, such as `domain/Notes/src/NotesDomain.php`. It says what the domain brings. The
journal reads that class and nothing else: it never scans folders for your classes.

## An extension is a domain in a Composer package

An extension looks the same as a domain of the journal. The only difference is where it stands: in `vendor/`, put there
by Composer.

```text Folders
domain/Notes/src/NotesDomain.php                       a domain of the journal
vendor/acme/box-labels/src/BoxLabelsDomain.php         a domain from your package
```

So whatever a domain of the journal can do, yours can do too. And when you wonder how something is done, the answer
stands in a domain you can read.

You add it in two steps: Composer brings the code, and one line in `config/journal.php` switches it on.

```sh
composer require acme/box-labels
```

**`config/journal.php`**

```php
'domains' => [
    ChatDomain::class,
    // …
    PluginsDomain::class,
    BoxLabelsDomain::class,
],
```

There is no separate developer kit. You write an extension inside a copy of the journal, so you have all its classes,
its tests and its code rules at hand.

A large extension can hold several domains instead of one. Its namespace and folders are then laid out otherwise:
[Split an extension into domains](split-into-domains.md).

## Three places

```text The way to a journal
 your extension                 your copy of the journal             a running journal
 github.com/acme/box-labels ──▶ github.com/acme/agent-journal ──▶    on a machine or a server
 the package                    requires the package,                is installed and updated
                                names it in config/journal.php       from your copy
```

- **Your extension** is a repository of its own, with a `composer.json`.
- **Your copy of the journal** is a fork, or any other copy, of `jessegall/agent-journal`. It holds only three small
  changes of yours: the package in `composer.json` and `composer.lock`, the line in `config/journal.php`, and the
  routes and types that are generated for the frontend.
- **A running journal** is installed from your copy, and its updates come from there too. The package comes along by
  itself.

A journal that was installed from `jessegall/agent-journal` cannot be extended by hand: its next update replaces the
files. Install it from your copy instead.

## One rule about the name

The package has the name of its domain, or, with [several domains](split-into-domains.md), of the extension.

| Package | Namespace | Domain class |
|---|---|---|
| `acme/recipes` | `Domain\Recipes` | `Domain\Recipes\RecipesDomain` |
| `acme/box-labels` | `Domain\BoxLabels` | `Domain\BoxLabels\BoxLabelsDomain` |

The vendor name, here `acme`, is free. The rest is not:

- The namespace starts with `Domain\`, with one word after it. The journal reads the owner of a class from there.
- The part after the slash is that word in lower case with dashes. The frontend reads the owner of a Vue file from the
  folder in `vendor/`. With another name it does not find your Vue files.
- The class ends in `Domain` and stands in `src/`. The journal takes the folder above `src/` as the folder of your
  domain, and looks for your texts there.

### Names the whole journal shares

Some names have no namespace. When two domains use the same one, the journal refuses to work, or one takes the place of
the other. Begin them with the name of your domain:

| Name | Example |
|---|---|
| the type of a record | `box_label` |
| a table | `box_labels` |
| the class name of a command | `CreateBoxLabelCommand` |
| the name of a tool for agents | `box_labels_create` |
| a route name and an address | `box-labels.index`, `/box-labels` |
| a file in `lang/en` or `config` | `box_labels.php` |

## What the journal finds by itself

Your domain class names your PHP classes. Some files are found by their place in the package instead:

| Place in the package | What it is |
|---|---|
| `lang/en/*.php` | texts |
| `config/*.php` | settings of the installation, merged into the config of the same name |
| `database/migrations/` | tables; the domain class names this folder |
| `resources/js/pages/`, `components/`, `exports/` | Vue files a page can name |
| `resources/js/layouts/FrameSection.vue`, `ShellSection.vue`, `ShellFooterSection.vue` | Vue files drawn around every page |
| `resources/js/menuActions.ts` | what a menu item does in the browser |
| `resources/css/journal.css` | colours |
| `resources/instructions/*.md` | a few lines for agents, in the skill “The journal” |
| `resources/skills/*/SKILL.md` | a skill of its own |
| `resources/skills/<name>/SKILL.md` | skills agents can open |
| `replaces/` | Vue files that take the place of the journal's own |

## What happens when the journal starts

1. The journal takes Agents and Inboxes, then every class in the `domains` list. A class whose code is missing is left
   out with a line in the log; the journal starts without it.
2. It leaves out a domain that is switched off in the settings, one whose required domain does not run, and one that
   another domain disables.
3. It loads the texts and config of every domain in the list, also of one that is switched off, so the settings can
   show its name.
4. It loads the migrations, pages, routes and listeners.

The list is read in order. For texts the last one wins: put your line below the domains whose words you change.

## Two moments: starting and building

PHP reads your package when the journal starts. The browser gets files that were **built** before: Vue files, colours,
and the routes and types they use.

| You changed | What has to happen |
|---|---|
| PHP, texts, config | the journal starts again |
| A migration | `php artisan migrate`, then start again |
| A page, its address, or a class sent to the browser | `npm run types:generate`, then build |
| Vue, CSS, `replaces/` | build; the development server does this by itself after a restart |

[Your first extension](first-extension.md#the-loop) has the commands.
