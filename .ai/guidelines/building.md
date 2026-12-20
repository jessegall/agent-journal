# Building something

## Reuse first

Answer in order and stop at the first yes.

1. Does something do the job already? Use it as it is; the caller sets it up.
2. Would it after a small change that makes it general, such as a contract in place of one class? Make that change on its own, and
   let the first user fill it in too.
3. Do two features need the same new thing? Build it once, with the first as its first user.
4. Is it one step, check or calculation for one class? It is a method of that class.
5. Otherwise it is a new class, when it has two callers or a duty of its own. A fake in a test is no caller.

- What differs between callers is declared by the caller. Nothing checks which feature, page, domain or driver is calling, and no flag
  switches a construct for one of them.
- Two classes or methods that differ only in names and values are one.
- What reads and writes files is a class of its own, such as `TextFileDisk`. A `Store` reads and writes records. A step shared by several owners stands with the subject it is about.
- Choose the simple shape: one version number protects a record against an old page and a repeated press. What can be left
  out when it is read needs no cleaning job.

## Nothing dead, nothing old

- Code nothing in the running journal reaches goes, together with the tests that only test it. Write no class ahead of its caller.
- What is replaced goes in the same change: no fallback, no second path, no old column or route. Code that has to wait for that is
  marked `@deprecated`, and nothing new uses it.
- Old code in the Git history is read to learn what it knew, never copied.

## Decisions

- A choice the work needs is made, not asked. Write it down with its reason, for the owner to read later.
- An agreement with the owner goes into the guideline it belongs to, in the same change as the code. Then run `composer guidelines`,
  which makes `AGENTS.md` of these files.

## This project

- The journal you work in may run from this checkout. Hot reload is off by default, so an edit never restarts it: a commit
  reaches it when the owner presses Update now in the settings, which migrates and restarts it on the commit the checkout
  points to.
- Hot reload is switched in the settings under Developer, shown in local development only, with `JOURNAL_HOT_RELOAD` in
  `.env` as its default. Switch it on only while no agent works in the journal.
- Read the code before you say how something works.
- An agent of the journal works through MCP tools. It has no `journal` command.

## Languages and scripts

- PHP runs in our own server containers. Shell runs everywhere else: in agent containers, on someone's machine, in the installer and the
  terminals. TypeScript and Vue run in the browser. There is no Python in the codebase.
- A script is POSIX sh with the standard tools and jq, never Bash or awk. It holds shell only: a piece of JSON or PHP is a file of
  its own, and JSON is written with an encoder.
- It reads as a list of steps: a short header, small functions named verb_noun, a `main` that takes each value from the step that gives
  it, and `main "$@"` last. Everything a step assigns is `local`.
- Code two scripts need stands once in the shared library. `compose.yaml` holds no script.
- Read Git's exit status before you search its output.

## Images

- Every image is built on the user's own machine from source they can read. None comes from a registry of ours.
- Docker decides what is built again. Change what goes into an image in its files, never in a running container.
- `.dockerignore` names each folder our images hold. What an installation never uses has `export-ignore` in `.gitattributes`.
