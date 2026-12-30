# Tools and instructions for agents

An agent is an AI program, such as Claude Code, that works through the journal. It does not see your pages. It gets:

| What it gets | You write |
|---|---|
| something it can do | [a tool](#a-tool-that-changes-something) |
| how and when to do it | [how your part works](#how-your-part-works) |
| what is there now, when it starts | [a part of the overview](#the-overview) |
| a way of working it reads when needed | [a skill](#a-skill) |
| a push at the right moment | [a state](states.md) |

Start with a tool. Add the rest when you see that agents need it.

## A tool that changes something

The tool names a command, and which of its values the agent may give. The journal does the rest: it checks the values,
runs the command as the agent, and answers with the record or with the refusal.

**`src/Mcp/Tools/UpdateBoxLabelTool.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\BoxLabels\Commands\UpdateBoxLabel\UpdateBoxLabelCommand;
use Domain\BoxLabels\Enums\BoxLabelStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('box_labels_update')]
#[Description('box_labels.tools.update')]
final class UpdateBoxLabelTool extends CommandTool
{
    protected string $command = UpdateBoxLabelCommand::class;

    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'label' => $schema->string()->description(__('box_labels.tools.label'))->required(),
            'title' => $schema->string()->description(__('box_labels.tools.title')),
            'note' => $schema->string()->description(__('box_labels.tools.note')),
            'status' => $schema->string()->enum(BoxLabelStatus::class)->description(__('box_labels.tools.status')),
        ];
    }
}
```

- **`#[Name]`** is unique in the whole journal: the name of your domain, and then what it does.
- **`#[Description]`** is the key of a text in `lang/en`. The agent chooses its tools by these words, so say what the
  tool does and what comes back.
- **The names in `schema()`** are the names of the command's values. A record that the command calls `$labelId` is
  `label` here, and the agent gives its id.
- Name the tool under `tools:` in the domain class.

A command that needs no record has the same tool without that first value:

**`src/Mcp/Tools/CreateBoxLabelTool.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\BoxLabels\Commands\CreateBoxLabel\CreateBoxLabelCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('box_labels_create')]
#[Description('box_labels.tools.create')]
final class CreateBoxLabelTool extends CommandTool
{
    protected string $command = CreateBoxLabelCommand::class;

    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description(__('box_labels.tools.title'))->required(),
            'note' => $schema->string()->description(__('box_labels.tools.note')),
        ];
    }
}
```

Agents and pages run the same commands, so a rule you write in the model holds for both.

### More than the record has

Of a record the agent gets a short answer: its id and what is new. To tell it more, say so in the tool. The resource stays
as it is, as it holds only the columns of the model:

```php
#[Override]
protected function outputOf(mixed $result): array
{
    return [
        'label' => $result->id,
        'stillToPrint' => BoxLabel::query()->withStatuses(BoxLabelStatus::Open)->count(),
    ];
}
```

`$result` is what the command gave back.

### Show what it answers

The help has a page for every tool, with what it gives back. A test of the tool writes that down, once with this command
and again when the answer changes:

```sh
docker compose exec app php tests/bin/record-tool-answers.php vendor/acme/box-labels/tests/CreateBoxLabelToolTest.php
```

It writes `resources/tool-answers.json` beside your code. That file belongs in your package. A test of a tool whose answer
does not fit it fails, and says so.

## A tool that lists

**`src/Mcp/Tools/IndexBoxLabelsTool.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Mcp\Tools;

use App\Mcp\IndexTool;
use Domain\BoxLabels\Http\BoxLabelFilter;
use Domain\BoxLabels\Models\BoxLabel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * @extends IndexTool<BoxLabel>
 */
#[Name('box_labels_index')]
#[Description('box_labels.tools.index')]
final class IndexBoxLabelsTool extends IndexTool
{
    #[Override]
    protected function query(Request $request): Builder
    {
        return BoxLabel::query()->latest('number');
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'title' => $record->title,
            'status' => $record->status->value,
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return BoxLabelFilter::class;
    }
}
```

Every item gets its id by itself, and its number when the record has one. The agent can ask for the next page, and for
one of your filters. Keep an item short: an agent pays for every word it reads. Override `detailsOf()` for more about a
record, which the agent gets when it asks for one by its id.

## A tool that does something else

Anything else is a class on `App\Mcp\JournalTool` with a method `handle()`, such as one that only reads. A class that
changes something is always a `CommandTool`. A complete example is
`domain/Scripts/src/Mcp/Tools/ReadScriptTool.php`.

These attributes say more about a tool:

| Attribute | When |
|---|---|
| `#[Policy(BoxLabel::class, Authorize::Update)]` | only who may change this record can use it |
| `#[UseWords('box_labels.tools.done')]` | the words people see when an agent used it, if the name does not say it well |
| `#[SensitiveTool]` | a key or a password goes through it, so the journal keeps nothing of the call |

## How your part works

An agent reads how the journal works when it starts, and again after its memory was made shorter. Your domain adds its
part in one of two ways:

| How much | Where | What an agent gets |
|---|---|---|
| **A few lines** | `resources/instructions/labels.md` | a section in the skill “The journal”, together with those of the other domains |
| **A whole subject** | `resources/skills/labels/SKILL.md` | a skill of its own; with `required: true` every agent reads it at each start |

A few lines are nearly always enough. The journal itself has a required skill only for messages, tasks, memory,
processes and searching.

**`resources/instructions/labels.md`**

```md
# Labels

- Make one with `box_labels_create` when somebody packs a box. Say what is in it, in a few words.
- Set it to `printed` with `box_labels_update` once its label came out of the printer.
```

Write what an agent cannot know from the descriptions of your tools: **when** to use them, and what your users expect.
Every agent reads it each time, so keep it to a few lines.

Users can read the text under **Instructions** in the journal, but not change it.

**`resources/skills/labels/SKILL.md`**

```md
---
name: Labels
description: "Read before you pack a box: how to make its label, print it and put it on."
required: false
---

# Labels

…
```

The description says when to open the skill.

**Does an agent need it for your tools?** Name it on each tool that makes or changes something, or on the base class of
your tools. An agent then has to read the skill before it uses the first one, and nobody else pays for it:

```php
use App\Mcp\Attributes\RequiresSkill;

#[Name('box_labels_create')]
#[RequiresSkill('labels')]
final class CreateBoxLabelTool extends CommandTool
```

Leave it off tools that only read, so an agent can always look something up.

## Nothing at a start

The journal puts nothing in the context of an agent when a session starts or after its memory was made shorter, except one
line that sends it to its overview. Every domain could add to it, and Claude Code and Codex cut a long text off without a
word. So a `ContextLine` your state yields at `SessionStarted` or `SessionResumed` does not reach the agent. Put it in the
overview, in a skill, or give it with the first tool.

## The overview

The overview is what an agent reads first: the project, the task and the plan it works on, its memories, and what runs for it. A new
session goes on with it as the same agent, also with another program, so it holds what an agent has, and never how
something works. Your domain adds a part to it. Leave it empty when there is nothing to do, and the heading stays away.

The higher the `priority()`, the higher your part stands. The project has 1100, the task in focus 1090, the plan 1080,
memories 1000, subagents 700 and processes 600; everything else has 500 or less. An agent gets the whole overview, so nothing you give is
left out. Can there be very many? Give the first ones, and a last line with how many more there are and which tool reads
them.

**`src/Overview/BoxLabelOverviewSection.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use Domain\BoxLabels\Enums\BoxLabelStatus;
use Domain\BoxLabels\Models\BoxLabel;
use Override;

/**
 * The labels that still have to be printed, in an agent's overview.
 */
final readonly class BoxLabelOverviewSection implements OverviewSection
{
    #[Override]
    public function heading(): string
    {
        return __('box_labels.overview.heading');
    }

    #[Override]
    public function priority(): int
    {
        return 400;
    }

    #[Override]
    public function linesFor(Actor $actor): array
    {
        return BoxLabel::query()
            ->withStatuses(BoxLabelStatus::Open)
            ->oldest('number')
            ->limit(20)
            ->get()
            ->map(fn (BoxLabel $label): string => __('box_labels.overview.line', [
                'number' => $label->number,
                'id' => $label->id,
                'title' => $label->title,
            ]))
            ->values()
            ->all();
    }
}
```

Name it in `extensions:`. Give the id with each line, as tools take ids. Put a limit on the number of lines.

## A skill

Is it more than a few lines, and only needed sometimes? Write a skill. The agent sees its name and description, and
opens it when the work asks for it.

**`resources/skills/packing/SKILL.md`**

```md
---
name: Packing boxes
description: How a box is packed and labelled. Read it before you pack one.
required: false
---

# Packing boxes

1. Put the heavy things at the bottom.
2. Make the label with `box_labels_create`, and name the room the box goes to.
```

The three lines at the top are all needed. With `required: true` every agent has to read the skill at the start of its
work. The folder's name is the key of the skill: keep it when you change the name.

## Ask for one reply

`App\Engine\Drivers\Contracts\DisposableAgent::ask($prompt, QuestionsReply::class)` asks an agent that lives for this one
reply. The reply is a class that extends `Reply`; its public properties are what the agent must give. It gives back no
reply when one value is wrong.

```php
final class QuestionsReply extends Reply
{
    /**
     * @param  list<string>  $points
     * @param  list<AskedQuestion>  $questions
     */
    public function __construct(
        #[MayBeEmpty]
        public readonly string $about,
        public readonly array $points,
        #[Max(3)]
        public readonly array $questions,
    ) {}
}
```

- A property is a `string`, `int`, `bool` or a list: `list<string>`, or a list of a class of yours that extends
  `JournalDto` and is written the same way. Name what a list holds in the constructor's comment.
- A text has words, unless it carries `#[MayBeEmpty]`. A list may be empty.
- `#[Min]` and `#[Max]` limit the length of a text, the size of a number and how many a list holds.
- At most three lists stand inside each other.
- Ask from a queued job: the call starts a container and waits for it.
- Name who asks with `userId: new Some($userActorId)`, for an agent the id of its user: their accounts are then used.
  Without an account for them `ask` throws `DisposableAgentRefused`, whose message says so.
