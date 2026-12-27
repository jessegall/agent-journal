# Checker of a plugin

A plugin can check a project with a program of its own. The program is a container image. What it finds shows in the
journal as for every check: findings, tasks for them, reviews and numbers.

## Declare it

```json
{
    "key": "words",
    "version": "1.0.0",
    "manifestVersion": 1,
    "protocolVersion": 1,
    "permissions": ["project.read", "checks.run", "checks.run-image"],
    "files": ["skills/words.md"],
    "checker": {
        "label": "Count words",
        "image": "ghcr.io/someone/words@sha256:0123…",
        "command": ["check", "{project}"]
    }
}
```

| Field | What it is |
|---|---|
| `label` | the words on the button that starts it, on one line of at most 30 characters; “Scan” when left out |
| `image` | the image with its whole `sha256` digest; a tag alone is refused, as what stands behind it can change |
| `command` | the program and its arguments, each a text of its own; `{project}` becomes the folder of the project |
| `key` | the name of the check, `checker` when left out |
| `files` | patterns of the files it reads, every file when left out |
| `detect` | the arguments that look for the folders to check, see [Finding the folders](#finding-the-folders) |
| `detect_again` | the same for the button that looks again, `detect` when left out |
| `detect_label` | the words on that button, at most 30 characters; “Find folders” when left out |

The user sees "Run its own program" with the image before they approve the release. Another image is a new release, which
they approve again.

## How it runs

- The journal gets the image once, from a registry that asks for no sign-in.
- The program sees one copy of one project, which it can only read. It can write to a small `/tmp`.
- It has no network and no keys, one processor, 2 GB of memory and 20 minutes. The user can stop it.

## Finding the folders

A project has a list of folders to check and one of folders to leave out. A plugin that names `detect` fills in both the
first time it is switched on. From then on a user changes them, or presses the button that looks again.

```json
"checker": {
    "image": "ghcr.io/someone/words@sha256:0123…",
    "command": ["check", "{project}"],
    "detect": ["folders", "{project}"],
    "detect_label": "Auto detect"
}
```

It runs in the same image, within 5 minutes, and prints one line of JSON. Without a folder in `paths` the lists stay as
they are.

```json
{"paths": ["app", "lib"], "exclude": ["**/tests"]}
```

## What it prints

One JSON report on its output, of at most 64 MB. It ends with exit code 0, or with 3 when it could not read everything.
Any other exit code is a check that stopped. What it prints as errors is not read.

```json
{
    "version": 1,
    "checker": "1.0.0",
    "revision": "abc",
    "complete": true,
    "rules": {"checked": ["long-word"], "skipped": []},
    "files": {"checked": ["docs/a.md"], "unchecked": []},
    "findings": [{"rule": "long-word", "path": "docs/a.md", "line": 3, "text": "Too long"}]
}
```

- **`path`** is relative to the project. A finding in a file the check is not for is left out.
- **`skipped`** and **`unchecked`** hold what it left out, each with a `reason`: `{"rule": "…", "reason": "…"}` and
  `{"path": "…", "reason": "…"}`.
- **`complete`** is false when a promised rule or file was not checked.
