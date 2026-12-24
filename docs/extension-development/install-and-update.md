# Install, update and take out

Nobody installs an extension by itself. They install **a copy of the journal** that has it: your fork, with your package
in its `composer.lock`. [Keep it](first-extension.md#keep-it) shows how your package gets in there.

> Tried so far: a package from a Git repository in a copy of the journal, on one computer. **Not tried with a real one**:
> a private repository, and a journal in a Kubernetes cluster. Both are built as this page describes.

## Before others install it

1. Your package comes from its repository, and not from the folder `packages/`. An image holds only the journal's own
   files, so its build cannot find that folder.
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

## Update

An installed journal looks at the branch it came from. Push to your copy, and its owner gets the update in the journal's
settings, or by itself when they chose that. By hand it is `./update.sh` in the folder of the journal.

An update builds the new version first, while the old one goes on. It makes a copy of the database, runs the migrations
and starts the new version. When something fails before that start, the old version stays.

Two moments for you:

- **You changed your extension.** Push it, run `composer update acme/box-labels` in your copy, commit, push.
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

On your own computer, while you develop, Composer needs a key too:
[its manual](https://getcomposer.org/doc/articles/authentication-for-private-packages.md) says how you give it one.

## A cluster

In a Kubernetes cluster the journal runs from images that are built out of your copy, with your extension in them.
Choose the cluster in the installer, or set `JOURNAL_PLACE=cluster`. An update builds new images from your copy.

## Switch it off, or take it out

Switching off is for a while: an owner does it in the settings, and can switch it on again.

Taking out is for good. In your copy of the journal:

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
