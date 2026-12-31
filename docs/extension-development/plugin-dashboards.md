# Dashboard of a plugin

A plugin can show a dashboard on the page of each project it is on for. It prints JSON, and the journal draws that in its
own style. No code of the plugin runs in the journal or in the browser.

It also opens beside a chat whose agent works in the project, from the three dots of the chat, and on a phone. There is
room for one column there: blocks of a `row` stand below each other, and a table shows its first column with the others
below it. So put what names a row in the first column.

## Declare it

```json
{
    "key": "words",
    "version": "1.0.0",
    "manifestVersion": 2,
    "protocolVersion": 1,
    "permissions": ["dashboard.show"],
    "files": ["tools/dashboard.sh"],
    "dashboard": {
        "title": "Words",
        "command": ["sh", "tools/dashboard.sh", "{input}"],
        "everyMinutes": 60
    }
}
```

| Field | What it is |
|---|---|
| `title` | the name on the tab, at most 40 characters |
| `command` | the program and its arguments, each a text of its own |
| `everyMinutes` | how often it is made by itself, from 15 minutes to a week; leave it out for never |

The user sees "Show a dashboard" before they approve the plugin.

## What the command gets

The command runs in a container without network, with the plugin's files below `tools/`, for at most 25 seconds. `{input}`
becomes the path of a JSON file. A plugin with a `checker` runs this command in its own image, which has no files below
`tools/` and needs `sh` for `{input}`.

The file holds:

```json
{
    "project": "Webshop",
    "check": {
        "endedAt": "2026-12-24T10:15:00+00:00",
        "files": 420,
        "findings": [
            {"rule": "long-line", "path": "docs/start.md", "line": 4, "text": "130 characters", "isNew": true}
        ]
    },
    "kept": {
        "words": {"2026-12-23": 1497, "2026-12-24": 1511}
    }
}
```

`check` is the newest check of this plugin in the project, with at most 20,000 findings, and `null` before the first one.

`kept` holds the numbers the earlier dashboards of the project kept, by their name and day.

`{project}` becomes the folder of the project, read only: the copy which that check read. It needs a `checker` and the
permission `project.read` too, and gives "No checks yet" until a check ran.

## When it is made

- After each check of the plugin in the project.
- When somebody presses Refresh.
- Every so many minutes, when the manifest says so.

It is never made while a page loads. When the command fails, the last good dashboard stays, with what went wrong.

## Print it

```json
{
    "version": 1,
    "start": "overview",
    "keep": {"words": 1511},
    "pages": {
        "overview": {
            "title": "Overview",
            "blocks": [
                {"type": "row", "blocks": [
                    {"type": "number", "label": "Words", "value": 1511, "tone": "warn", "note": "84 files"},
                    {"type": "number", "label": "New", "value": 14, "since": "2026-12-23"}
                ]},
                {"type": "bars", "title": "Longest", "items": [
                    {"label": "docs/start.md", "value": 130, "note": "12 lines", "open": "file/start"}
                ]}
            ]
        },
        "file/start": {
            "title": "docs/start.md",
            "parent": "overview",
            "blocks": [
                {"type": "table", "title": "Lines", "columns": [
                    {"key": "line", "label": "Line", "type": "number"},
                    {"key": "text", "label": "Text"},
                    {"key": "changed", "label": "Changed", "type": "date"}
                ], "rows": [
                    {"line": 4, "text": "A long line", "changed": "2026-12-22"}
                ]}
            ]
        }
    }
}
```

A dashboard has pages, each with a key of its own such as `file/start`. `open` goes to a page, and `parent` is where the
way back leads. `keep` names numbers the journal keeps with the date, at most 20. It keeps one a day, the last of that day,
for 100 days. A `trend` draws one of them.

| Block | Fields |
|---|---|
| `row` | `blocks`: stand beside each other |
| `card` | `title`, `blocks`: stand together under the title |
| `heading` | `text` |
| `text` | `text`: simple Markdown, without pictures or HTML; only `https` addresses open |
| `number` | `label`, `value`, `note`, `since`, `tone`, `open` |
| `bars` | `title`, `order`, `items` with `label`, `value`, `note`, `open` |
| `progress` | `title`, `items` with `label`, `value`, `of`, `tone`, `open` |
| `table` | `title`, `columns` with `key`, `label`, `type`; `rows` with a value for each key, and `open`; `sortable` |
| `list` | `title`, `items` with `title`, `note`, `tone`, `open` |
| `facts` | `title`, `items` with `label`, `value`, `type` |
| `code` | `title`, `text`, `firstLine`, `marked`: the numbers of the lines that matter |
| `file` | `path`, `line`: a file of the project, which opens in the journal |
| `trend` | `title`, `of`: the name of a number in `keep`; `lessIsBetter` |
| `button` | `label`, `tool`: the `id` of a tool of the same plugin; `fields` for that tool |

- **`type`** of a column or a fact is `text`, `number`, `date` or `path`; text when it is left out.
- **`tone`** is `neutral`, `good`, `warn` or `danger`, and shows as a small sign. There are no colours to choose.
- **`order`** is `value` for the highest first, which it is when left out, or `given` for your own order.
- **A button** shows to who may start a check. A tool that runs as a check starts one, and the dashboard is made again
  after it. What any other tool prints shows as text below the button. As the first block of a page it stands beside the
  title.
- **A date** is a day, such as `2026-12-24`. The journal writes it out, so never print "today": tomorrow that is wrong.

## Limits

- 1 MB of JSON and 500 pages.
- 200 blocks on a page, at most four deep in each other.
- 1,000 rows in a table, with at most 12 columns, and 1,000 items in any other list.
- 120 characters in a title or a label, 200 in a note, 500 in a value, 20,000 in a text, 100,000 in code and
  40 in a button.

A block of a type the journal does not know shows as "Not supported", and the others still show. Anything else that is
wrong refuses the whole dashboard, and the last good one stays. The refusal names the block and where it stands, such as
`Invalid value in bars · pages.overview.blocks.2.items.0.value`.
