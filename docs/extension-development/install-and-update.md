# Install, update and take out

There are two ways to get an extension into a journal:

| Way | For |
|---|---|
| [**A link in Settings**](#install-from-a-link) | a journal installed on a machine with Docker, or in a cluster whose images are built there |
| [**A copy of the journal**](#install-a-copy-of-the-journal) with your package in its `composer.lock` | every journal, and an extension that needs packages, or replaces screens or colours |

## Install from a link

An owner opens **Settings, Extensions**, pastes the address of your repository and presses **Review**. The journal reads
the files without running any of them, shows what the extension adds and whether it fits, and asks for the owner's
password at **Install**. Then it builds itself anew with your extension, tries it on a copy of its data and switches
over, while the old version goes on working. When anything fails, everything is put back as it was.

A journal in development, or in a cluster that takes its images from a registry, says that it cannot do this.

**The link** can be `acme/box-labels`, `https://github.com/acme/box-labels`, `git@github.com:acme/box-labels.git` (read
over https) or the address of another Git server. Add `/tree/<branch>`, `/releases/tag/<tag>` or `/commit/<commit>` for
one version. A link with a key or a password in it is refused.

**A private repository** is read with an account the owner connected under **Integrations**.

### What your repository must be

- A file `composer.json` with a name `<maker>/<name>`, and `src/<Name>Domain.php` in the namespace `Domain\<Name>`,
  with `<Name>` the name in capitals: `acme/box-labels` gives `Domain\BoxLabels\BoxLabelsDomain`.
- `require` names only `php` and `ext-…`.
- A file in `lang` or `config` is called after your extension: `lang/en/box_labels.php`.
- No `replaces/` and no `resources/css/journal.css`.
- Its tables [begin with its name](records.md#the-table).
- At most 2,000 files and 10 MB. The journal reads `composer.json`, `src`, `lang`, `config`, `database`, `resources`,
  `routes`, and `README`, `CHANGELOG` and `LICENSE`. Tests and other folders stay behind.

[When something goes wrong](mistakes.md#an-install-is-refused) lists every reason for a refusal.

### The tag is the version

The journal installs your newest release: the highest tag that is a number, such as `v1.2.0` or `1.2.0`. A tag with
something after the number, such as `v2.0.0-beta`, is passed over. Without any release it takes the newest commit of
the default branch, and shows the short commit as the version.

So release by tagging, and do not move a tag you gave out.

**`CHANGELOG.md`** beside `composer.json` is read along with your files. Say there what changed in each version. The
journal does not show it on a page yet.

## When an update changes the journal

Before it switches over, an update loads every class of each extension against the new code. One that no longer fits,
because a class, a method or a constant it uses is gone, or it leaves out a method it now has to have, is switched off.
Its page says **Doesn't fit this version** and names what is missing. Its data stays, and it is on again by itself once
a version of it fits. The update goes on. Installing a version that does not fit is refused.

## Update from the command line

An owner updates an extension under **Settings, Extensions**, with their password. An administrator of the server can do the
same in the folder of the journal:

```sh
docker compose exec app php artisan extensions:update acme/box-labels
```

In a cluster it is `kubectl -n agent-journal exec journal-0 -c app -- php artisan extensions:update acme/box-labels`.

It takes the newest version from where the installed one came from, and tests it as the button does: when a page fails with
it, the version you have stays. It never installs an extension that is not there yet. The journal opens again with the new
version, which can close your window. Run the command again to see that it is **Up to date**.

## Uninstall

An owner chooses **Uninstall** in the menu of the extension, and answers one question:

- **Keep its data:** the extension goes and its tables stay. Install it again and all is back.
- **Delete its data:** its tables, settings and setup are deleted, after a backup unless they switch that off.

Uninstalling is refused while another extension needs yours.

Chats, agents, profiles and tasks that your extension made stay in both. Files it wrote itself, and tables it made while
it ran, stay too: the journal does not know them.

## Install a copy of the journal

Your copy is a fork or copy of the journal that requires your package. [Keep it](first-extension.md#keep-it) shows how
your package gets in there.

> Tried so far: a package from a Git repository in a copy of the journal, on one machine. **Not tried with a real one**:
> a private repository, and a journal in a Kubernetes cluster. Both are built as this page describes.

## Before others install it

1. Your package comes from its repository, or stands in the folder `packages/` of your copy, which the images take
   along. A package in `packages/` is committed in your copy.
2. `composer.json`, `composer.lock`, `config/journal.php` and `resources/js` are committed in your copy.
3. The tests pass: [Testing](testing.md).
4. Your copy is pushed to GitHub.

## Install from your copy

This is the installer of the journal, told to take your copy:

```sh
curl -fsSL https://raw.githubusercontent.com/jessegall/agent-journal/version-6/install.sh |
    JOURNAL_REPOSITORY=https://github.com/acme/agent-journal sh
```

`JOURNAL_BRANCH=…` takes another branch than `version-6`. The installer asks where the journal goes, builds it with your
extension in it, makes the tables and starts it.

**Is there a journal already?** Set these two lines in the `.env` of its folder, and run `./update.sh` there. It then
updates to your copy, and keeps everything that is in it:

```sh
JOURNAL_REPOSITORY=https://github.com/acme/agent-journal
JOURNAL_BRANCH=version-6
```

## Update a copy

An installed journal looks at the branch it came from. Push to your copy, and its owner gets the update in the journal's
settings, or by itself when they chose that. By hand it is `./update.sh` in the folder of the journal.

An update builds the new version first, while the old one goes on. It makes a copy of the database, runs the migrations
and starts the new version. When something fails before that start, the old version stays.

Two moments for you:

- **You changed your extension.** Push it, run `docker compose exec app composer update acme/box-labels` in your copy,
  commit, push.
- **The journal changed.** [Move to a newer commit](journal-version.md#move-to-a-newer-commit).

A migration that has run somewhere never changes again. Write a new one.

## Private repositories

Your extension, your copy, or both can be private on GitHub. One GitHub account must be able to read both.

| When | Which account |
|---|---|
| the first install | the one that is signed in with GitHub's own command: run `gh auth login` first |
| every update and image after it | the one that an owner of the journal connected, in the journal under **Integrations** |

For a private copy, the first command cannot fetch the installer from it without a key. So take the installer from the
public repository, as above. It fetches your copy with the key.

A package is first fetched without a key, and once more with it when that fails. The key goes to GitHub only. It is not
written in an image or in a log.

On your own machine, while you develop, Composer needs a key too:
[its manual](https://getcomposer.org/doc/articles/authentication-for-private-packages.md) says how you give it one.

## A cluster

In a Kubernetes cluster the journal runs from images that are built out of your copy, with your extension in them.
Choose the cluster in the installer, or set `JOURNAL_PLACE=cluster`. An update builds new images from your copy.

## Switch it off, or take it out

Switching off is for a while: an owner does it in the settings, and can switch it on again. When no page opens any more,
`./extensions.sh off` in the folder of the journal starts it without extensions that were installed from a link, and
`./extensions.sh remove <maker/name>` builds it without one.

Taking a package out of a copy is for good. In your copy of the journal:

1. Remove its line and its `use` line from `config/journal.php`.
2. `docker compose exec app composer remove acme/box-labels`
3. `docker compose exec app composer config --unset repositories.box-labels`
4. `docker compose exec app npm run types:generate`
5. Commit and push.

| What | Switched off | Taken out |
|---|---|---|
| pages, menu items, tools, listeners, jobs | gone | gone |
| instructions for agents | gone | gone |
| what it disabled | is back | is back |
| changed words, colours, replaced Vue files | **stay** | gone after a build |
| tables and their rows | stay | stay |
| settings people changed | stay | stay |

The tables stay on purpose, so nothing is lost when somebody takes your extension out by mistake. Does somebody want
them gone? Tell them in your `README.md` which tables are yours.

A domain that requires yours stops with it, in both cases.
