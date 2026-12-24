# Tools of a plugin

A plugin is not an extension: it is a folder with a `manifest.json`, and none of its code runs in the journal. It can
still give agents tools. The journal reads them from the manifest and runs each in a container of its own.

An agent has the tools of the plugins that are on in the project it works in, and no others. They come and go with the
plugin, without a restart.

## Declare a tool

```json
{
    "key": "words",
    "version": "1.0.0",
    "manifestVersion": 2,
    "protocolVersion": 1,
    "permissions": ["tools.run"],
    "files": ["tools/count.sh"],
    "tools": [
        {
            "id": "count",
            "title": "Count words",
            "description": "Counts the words of a text. Use it before you shorten one.",
            "input": {
                "type": "object",
                "properties": {"text": {"type": "string", "description": "The text."}},
                "required": ["text"]
            },
            "runs": "now",
            "command": ["sh", "tools/count.sh", "{input}"]
        }
    ]
}
```

The agent calls it `words_count`: the key of the plugin, a line and the `id`.

| Field | What it is |
|---|---|
| `id` | small letters, numbers and `_`; with the key of the plugin at most 48 characters |
| `title` | what the user sees, at most 80 characters |
| `description` | what it does and when to use it, at most 1,000 characters |
| `input` | the fields, as JSON Schema of an object, see below |
| `runs` | `now` or `process` |
| `command` | the program and its arguments, each a text of its own |
| `files` | only for a tool that reads files of the project: the field in which the agent names them, see below |

The fields may use these words of JSON Schema: `type`, `description`, `enum`, `default`, `properties`, `required`,
`items`, `additionalProperties`, `minimum`, `maximum`, `minLength`, `maxLength`, `minItems` and `maxItems`. Every field
has one `type`, a list says what it holds with `items`, and a name starts with a letter or `_`. Anything else is refused,
as one schema a model does not take would stop every agent of the project. A tool with the name of a tool of the journal
is refused too.

A plugin has at most 10 tools. `manifestVersion` 2 and the permission `tools.run` are both needed. The user sees "Add
tools" and the list of tools before they approve the plugin.

## Now, or as a process

**`now`** is for what is done at once. The agent waits for it, at most 25 seconds.

- `{input}` in the command becomes the path of a JSON file with the fields the agent gave.
- The files of the plugin below `tools/` are there, in the folder the command starts in.
- What the command prints is what the agent gets. Any exit code but 0 is a failure.
- There is no network, no key and no project, except the files the agent names.

### Files the agent names

A tool may read a few files of the project: name the field that holds them as `files`, give `{files}` in the command, and
ask for the permission `project.read-named`.

```json
{
    "id": "explain",
    "title": "Explain a finding",
    "description": "Explains a finding from the lines it points at. Name the file, never copy its code.",
    "input": {
        "type": "object",
        "properties": {
            "places": {
                "type": "array",
                "description": "The files the finding is about.",
                "items": {"type": "object", "properties": {"file": {"type": "string", "description": "Its path."}}}
            }
        },
        "required": ["places"]
    },
    "files": "places",
    "runs": "now",
    "command": ["sh", "tools/explain.sh", "{input}", "{files}"]
}
```

- `{files}` becomes a folder with those files at their own paths, and nothing else of the project but its set-up files when
  it has them: `composer.json`, `package.json`, `pyproject.toml`, `go.mod` and `.commandments/config.json`.
- They come from the copy the newest check of your plugin read, so the tool sees the code that was judged. Without a check
  the agent is told to run one first.
- At most 5 files of 200 KB. A file that may hold keys, a link and a path outside the project are refused.
- `JOURNAL_PROJECT_NAMES` holds what the project goes by, as a JSON list. Leave those names out of anything that may leave
  the journal.

**`process`** is for a check of the project. It gets a card in the chat, a place in the line and Stop.

- The plugin needs a `checker`, and the command names `{project}`.
- The field `reach` says what the checker reads: `changes` or `project`. When the agent leaves it out, the `default` of
  that field in your manifest counts, and without one the whole project.
- The agent gets the number of the check at once, and reads its findings with `plugin_checks_read`.

## Good to know

- **Nothing is sent outside.** A tool that wants to report something gives the text back, and the user decides.
- **A profile with a list of journal tools** refuses the tools of a plugin.
- **An older journal** refuses a manifest with `manifestVersion` 2. Keep 1 as long as you have no tools.
