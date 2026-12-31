# When something goes wrong

Look here first: at what you see, then at what it mostly is. To read the log of your journal, in its folder:

```sh
docker compose logs --tail 100 app
```

## The journal does not start, or every page fails

| The message says | What to do |
|---|---|
| a class is not found | Composer does not know your package yet. Run `docker compose exec app composer reinstall acme/box-labels`, then restart |
| `Domains may never require each other in a circle` | Two domains need each other. Take one of the two out of `dependencies()`, or make it [optional](domain-class.md#the-domains-yours-stands-on) |
| `is named twice. Name it once, as required or as optional` | The same domain stands in both lists. Take one out |
| `The record type … is named by both …` | Another domain has a record with that name. Give yours a longer one, such as `box_label` for `label` |
| a command has no handler | Put a class with the same name and `Handler` at its end beside the command |

Cannot find it? Take the line of your domain out of `domains` in `config/journal.php` and restart. The journal then
starts without your extension, and your tables stay as they are.

## Something of mine does not show

| You miss | What it mostly is |
|---|---|
| the whole extension | The line in `domains` is missing, or its code is. The log then says `is listed but its code is gone` |
| the whole extension, while the line is there | It is switched off in **Settings**, or a domain it requires is |
| one page, tool, command or part | Its class is not in `#[Registers]` of [your domain class](domain-class.md#the-attribute-registers). The journal looks nowhere else |
| my last change | The journal still has the old copy. Run [the command of the loop](first-extension.md#the-loop); `composer update` copies nothing |
| my change in a Vue file | The page files are old. Restart `vite`, and load the page anew |
| a word: I see `box_labels.title` in its place | The key is not in your language file, or the file is not named after your domain |
| my own words for a page of the journal | Your line in `domains` stands above the domain whose words you change. The last one wins |

## A page fails

- **A table does not exist.** Run `docker compose exec app php artisan migrate`.
- **Somebody gets "not found".** A record that a user may not see counts as missing. The model
  [decides who may see it](records.md#who-may-see-it).
- **A value is missing in Vue.** Give the value its place on the page class and run
  `docker compose exec app composer extension:generate -- acme/box-labels`.
- **It shows old values after a change.** Name the event of that change on the value, so the page
  [keeps up](pages.md#pages-that-keep-up).
- **A field I emptied holds the old text again.** Put `#[Present]` on it in the [data](commands-and-events.md#its-data).
- **`RelationNotSelected`.** You ask a record of another domain for something you did not read. Add the step `with…` to
  the [filters](other-domains.md#more-than-the-record-itself).

## A test fails

- **It worked, and now it does not.** Did you move to another commit of the journal? Look at
  [what changed](journal-version.md#move-to-a-newer-commit) between the two.
- **It is over its time limit.** A test that waits for real time, or reads a table row by row, is too slow. Move the
  clock with `$this->travel(...)`, and read the rows at once.
- **A `TypeError` in a method such as `createLine()`.** The journal wrote that method when `create()` of the child took
  something else. Run `composer extension:generate` [again](journal-writes.md#what-follows-from-your-code).
- **`… gives back something its page in the help does not show`.** The answer of a tool changed.
  [Write it down anew](agents.md#show-what-it-answers).
- **A check of the code fails.** Look at the rule counts at the end of
  `composer extension:check -- acme/box-labels`. For a repair tool the rule names, add
  `--package=acme/box-labels` to apply the repair in your package.

## An install is refused

An install from a link says why before the password, all reasons at once. Repair your repository, tag it and press
**Review** again.

| It says | What to do |
|---|---|
| Name the package maker/name | Give `name` in `composer.json` the form `acme/box-labels`, in small letters |
| Add … with its domain class | Add `src/<Name>Domain.php` with the class of your domain, in the namespace `Domain\<Name>` |
| The journal already has … | A domain of the journal has that name. Rename your package |
| The journal already has a package called … | Your package name is one the journal requires itself. Rename it |
| This is not where your … came from | The package was installed from another address. Use that one, or delete its kept data first |
| Its tables would clash with … | A table of the journal, or another extension, begins with your name. Rename your package and its [tables](records.md#the-table) |
| Rename the migration … | The journal has a migration with that name. Give yours another date or name |
| Require only php and ext- packages, not … | Take that line out of `require`. An extension that needs packages goes into [a copy](install-and-update.md#install-a-copy-of-the-journal) |
| Needs the PHP extension … | The image of the journal lacks it. Do without it |
| Needs …, which is not installed | Install that extension first, or make it an [optional domain](domain-class.md#the-domains-yours-stands-on) |
| This journal does not have: … | Your code names classes this journal lacks. Update the journal, or [move your extension](journal-version.md) to the commit it runs |
| Remove replaces/ | A page of the journal cannot be replaced by an install from a link |
| Remove resources/css/journal.css | The same for colours |
| Name … after the extension | A file in `lang` or `config` is called after your package, such as `box_labels.php` |
| Rename …: it has a character or step that isn't allowed | Use letters, digits, `.`, `_`, `-` and `/`. No step begins with `-` |
| Rename …: another name differs only in capitals | Keep one of the two |
| Its data is from a newer version: … or later | Install that version or a later one, or delete the kept data |

## An install fails

The screen then says **Couldn't install**, at which step, and that everything is back as it was. **Copy report** takes
the lines to read. **Try again** asks for the password again.

| It says | What it mostly is, and what to do |
|---|---|
| The yes was used or has expired | A yes is for one install and lasts an hour. Press **Install** again |
| Its files weren't allowed | The files did not pass the second check on the machine. Look at the refusals above, tag anew and **Review** |
| Its pages didn't build | A Vue or TypeScript file does not build. Build it in [a copy](install-and-update.md#install-a-copy-of-the-journal) first: `docker compose exec app npm run build` |
| It clashes with something in Journal | Two pages at one address or name, a record type, command or tool that exists, or a [setup key](setup.md) that is taken or not yours. The report names it |
| The try could not run | A container could not start, which says nothing about your extension. Look at Docker and the free memory on the machine, and try again |
| The backup didn't work | The database could not be written to the folder of the journal. Make room there and try again |
| The copy to try it on couldn't be made | The same: room on the disk, or memory |
| It changes more than its own tables | A migration made or changed something without your name. [The rule for tables](records.md#the-table) lists what is refused |
| A page failed with it | A page threw while it was tried. Open each of your pages in a copy with an empty database |
| Its tables couldn't be put in | The tables of the copy did not load into the database. The report has the line of Postgres |
| Journal didn't start with it | It built, but the journal failed with it. Your code did run for a moment: read the report |
| Stopped | Somebody pressed **Stop** |
| The install was cut off | The machine or the updater stopped halfway. Try again |
| Not enough room on the machine | Free disk space on the machine |
| Not enough free memory on the machine | A cluster needs 4 GB of free memory for the try |
| Not yet for a journal like this | The journal runs in development, or in a cluster that takes its images from a registry. Use [a copy](install-and-update.md#install-a-copy-of-the-journal) |
| Its data couldn't be deleted | It is uninstalled, and its data is kept. Choose **Delete** under **Uninstalled** again |

## An update fails

The old version stays, with your data. **Settings, System** shows what the update printed. Most often a migration
fails on data that your own journal does not have. Try it on a copy with rows of the older version, repair it, and push
again. A migration that ran somewhere never changes: write a new one.

## Still stuck?

[Tell us](https://github.com/jessegall/agent-journal/issues): what you wanted to make, the commit of the journal, and
the message you got. Take out keys, addresses and names first: everybody can read it there.
