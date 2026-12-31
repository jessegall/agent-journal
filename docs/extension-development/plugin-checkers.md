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
        "image": "ghcr.io/someone/words@sha256:0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef",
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
| `detect_label` | the words on that button, at most 30 characters; “Detect folders” when left out |

A release with a `checker` and no `image` cannot scan: the journal says the plugin needs an update.

The user sees "Run a custom image" with the image before they approve the release. Another image is a new release, which
they approve again.

## How it runs

- The journal gets the image once, from a registry that asks for no sign-in.
- The program sees one copy of one project, which it can only read. It can write to a small `/tmp`,
  and to [its two folders](#what-a-scanner-can-name).
- It has no network and no keys, one processor, 2 GB of memory and 20 minutes. The user can stop it.

## What a scanner can name

Besides `{project}`, the command may hold:

| The command holds | It becomes |
|---|---|
| `{changes}` | the path of a JSON file with the changed files, each with its `path`; left out in a scan of everything |
| `{projectId}` | the id of the project |

Two folders stay from one scan to the next: `/cache`, for what you remember, and `/data`, which the
[tools of the plugin](plugin-tools.md#what-the-command-can-name) see as `{data}`. The variable `REPORT` names a file in
`/data`. In a scan of the whole project, write your report there as well as printing it, so your tools can read it as
`{report}`.

Your image runs as the user `10001:10001`, whatever user it names, and both folders belong to that user.

## Finding the folders

A project has a list of folders to check and one of folders to leave out. A plugin that names `detect` fills in both the
first time it is switched on. From then on a user changes them, or presses the button that looks again.

```json
"checker": {
    "image": "ghcr.io/someone/words@sha256:0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef",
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

## Showing how far it is

A scan of a large project takes a while. Print on the error output, next to the report, which part is done, each time on a
line of its own. The user then sees the bar move, with "2,140 of 9,963 files".

```js
process.stderr.write(`Scanned ${Math.floor((done * 100) / total)}%\n`)
```

```python
print(f"Scanned {done}/{total}", file=sys.stderr, flush=True)
```

- Print a line that starts with `Reading ` as you read and one with `Judging by ` as you judge, and the user sees\n  “Reading · 40%” and then “Analyzing”; reading is then the first half of your percentage.\n- A percentage, a count such as `214/996`, and the sequence terminals know for it (`ESC ] 9;4;1;21 BEL`) all work.
- The journal looks every few seconds, so a line for each percent is enough.
- Empty the buffer after each line, as Python only does with `flush=True`. A line without a new line at its end does not
  arrive until the next one.
- Without any of it the user sees that the scan runs, and for how long.

## What it prints

One JSON report on its output, of at most 64 MB. It ends with exit code 0, or with 3 when it could not read everything.
Any other exit code is a check that stopped.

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
