# Help pages

Users read about the journal under **Help**, in the menu under its name. Your extension brings pages of its own, and
agents find the same pages with their search.

## Add a page

Put a Markdown file in `resources/help` of your package. That is all: there is nothing to register.

**`resources/help/how-labels-work.md`**

```md
---
position: 10
---
# How labels work

A label says what is in a box, so nobody has to open it.

## Make a label

Choose **New** on the [page of the labels](page:box-labels.index), or let an agent do it with
[box_labels_create](tool:box_labels_create).
```

- **The first heading** is the title of the page, and the first paragraph the line below it.
- **Each `##` heading** stands under "On this page", and is a place of its own in the search.
- **The file name** is the address of the page: `/help/subjects/box-labels/how-labels-work`.
- All files together are one subject, with the name and the icon of your domain.

## The lines at the top

What stands between the two lines of dashes says something about the file. You can leave all of it out.

| Word | What it does |
|---|---|
| `position` | a number: the lowest comes first. The subject stands where its first page does |
| `subject` | another name for the subject than the title of your domain |
| `icon` | another icon for the subject than the one in the menu |

## Link by name

Name what you link to, not its address. The journal finds the address, and it stays right when the address changes.

| Write | It opens |
|---|---|
| `page:box-labels.index` | the page of the journal with that route |
| `tool:box_labels_create` | the page about that tool |
| `setting:box-labels.color` | the settings your domain declares that one in |
| `help:tasks/how-tasks-work` | another help page: its subject and its file name |
| `#make-a-label` | a heading on the same page |

A name that is not there opens the first page of the help. So test your pages: read the address of every link with
`HelpLinkReader::findAddressOf()`.

## Take values from the code

A number you copy into a text is wrong as soon as the code changes. Write a placeholder instead, such as
`{{ automations.check_seconds }}`. Make one of your own with a class on `InstructionPlaceholder`, in `extensions:` of
your domain. A complete example is `domain/Automation/src/Instructions/CommandSecondsPlaceholder.php`.

## A page needs no list of your tools

The journal makes a page for every tool out of the tool itself: its fields, their limits and an example call. Write in
the help when somebody uses a tool, and link to it for the rest.

## Help of a plugin

A [plugin](plugin-tools.md) has no code in the journal, but it can bring help as well: put the Markdown files in the
folder `help`, and name them under `files` in its manifest. They stand in Help under the name of the plugin, as long as
it is on in a project.

## Fill the first page of the help

An extension that is the product a user works in can make `/help` its own. The help of the journal then stands one step
behind it, at `/help/journal`. Name the class under `extensions:` in your domain class:

```php
final readonly class BoxLabelsHelpFront implements HelpFrontExtension
{
    public function title(): string { return __('box_labels.help.title'); }
    public function line(): string { return __('box_labels.help.line'); }
    public function subjects(): array { return ['boxlabels']; }
}
```

`HelpFolder` accepts an `ExtensionIcon` in its icon option, such as `new Some(new ExtensionIcon('test-extension:note'))`.

`subjects()` names your own subjects, from `resources/help` or a `HelpSource`, in the order they stand there. With two
such extensions both stand on the page, each under its own title.
