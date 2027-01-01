# Which journal your extension fits

Version 6 of the journal is still in development. It has no version numbers yet, and anything your extension uses may
change: a class, an attribute, the name of a table, a page. So an extension fits one **commit** of the journal: the one
you made and tested it on. Once version 6 is on the branch `main`, a version number takes the place of the commit.

## Your copy keeps the two together

Your copy of the journal holds both sides: its own files are one commit of the journal, and `composer.lock` names one
commit of your extension. Whoever installs from your copy gets exactly that pair.

Your copy moves only when you move it. A journal that was installed from it stays on that pair too, as its updates come
from your copy.

> On GitHub, the button **Sync fork** moves your copy to the newest commit of the journal at once. Leave it alone, and
> take the steps below: then you test before anybody gets it.

## See what an update changes

Each update brings a list of what changed in what an extension may use: `docs/extension-development/changes/<update>.md`,
from update 47 on. The top says how many things stop working, and in which domain. **Change your code** holds those, with before and
after. **New** holds what you can now use, and **New options** what takes more than before while every call still works. A type that changed so that all you did before still works is not listed, such as a component's prop
that takes one more kind of value. Read it before you move to a newer commit. `composer extension:check` names each changed door
your extension uses, with its line in the newest list.

Whoever prepares an update makes the list from the code and commits it with that update:

```sh
php tools/extension-changes <commit of the update before> . --update=<update>
```

## Write the commit down

Add the journal's own repository to your copy, once:

```sh
git remote add journal https://github.com/jessegall/agent-journal.git
git fetch journal version-6
```

This prints the commit of the journal your copy stands on, also when you have commits of your own on top:

```sh
git merge-base HEAD journal/version-6
```

Write it in the `composer.json` of your extension:

```json
"extra": {
    "journal": {
        "commit": "05bb2cb1c7b"
    }
}
```

The page of your extension under **Settings** then shows "Made for journal 05bb2cb". That is where somebody who wants to
use your extension looks. The journal does not compare it with its own commit: your copy has commits of your own on top,
so the two always differ.

Does somebody else want to use your extension? Then their copy has to stand on that commit, or on one where the tests of
your extension pass.

## Move to a newer commit

Do this often: many small steps are easier than one big one.

**1. See what is new.** Nothing changes yet.

```sh
git fetch journal version-6
git log --oneline HEAD..journal/version-6
```

Do you replace a Vue file of the journal? Look whether the original changed, and take over what you need:

```sh
git diff HEAD...journal/version-6 -- domain/Chat/resources/js/pages/chat/Chat.vue
```

**2. Take it over, on a branch.** If it goes wrong, you throw the branch away.

```sh
git switch -c newer-journal
git merge journal/version-6
```

To go to one commit instead of the newest, name it: `git merge 05bb2cb1c7b`.

**3. Solve the conflicts.** There are few, as your copy differs from the journal in a few files only.

| File in conflict | What you do |
|---|---|
| `composer.lock` | take the journal's, and let Composer add your package again: the two commands below |
| `config/journal.php` | keep both: the journal's lines and yours |
| `resources/js/generated`, `routes` or `actions` | take the journal's; step 4 makes them again |

```sh
git checkout --theirs composer.lock
docker compose exec app composer update acme/box-labels
git add composer.lock
```

**4. Bring your own journal up to date.**

```sh
docker compose up -d --build app web vite reverb queue
docker compose exec app composer install
docker compose exec app php artisan migrate
docker compose exec app npm run types:generate
docker compose restart app queue vite
```

**5. Run your tests and the type check.**

```sh
docker compose exec app vendor/bin/phpunit vendor/acme/box-labels/tests
docker compose exec app vendor/bin/phpstan analyse --memory-limit=1G vendor/acme/box-labels/src
```

PHPStan finds what your tests do not touch: a class that is gone, or a method with another parameter.

**6. Repair your extension.** Search the journal for how its own domains do it now. `git log -p` on the file that
changed shows how they were changed, and that is mostly the change you need too.

**7. Look at your pages.** Open each one, and try each action.

**8. Write down the new commit** in the `composer.json` of your extension. Commit and push your extension. Then bring
your copy to that commit of it, and take the branch over:

```sh
docker compose exec app composer update acme/box-labels
git add --all
git commit
git switch version-6
git merge newer-journal
git push
```

From this push on, journals that were installed from your copy get the new pair with their next update.

## What to change, by date

Only what an extension of before does not work with any more. The newest stands first.

| Since | What is new | What you do |
|---|---|---|
| 30 December 2026 | A [record that waits for a user](other-domains.md#what-waits-for-a-user) is also found by who asked | Give your class on `WaitingQuerySource` the method `askedBy`. Without it the journal does not start. |
| 30 December 2026 | In a test, work in a queue runs at once, also what waits for a time | A test that wants work to wait calls `Queue::fake()`, and runs the job itself. |
| 30 December 2026 | Only a [state](states.md) starts an agent or tells it something | Your code called the agents' Api to start one with a notice or a record, or to hold a text for one? Move that to a state that yields a `WakeLine` or a `HeldLine`. The old methods are gone, and PHPStan finds each call. |
