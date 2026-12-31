# Drive an agent with states

An agent is driven from a state, and from nowhere else. To drive is to tell it something, to stop it from doing
something, to make it wait, or to wake it. No listener, job, controller or tool of yours does that. It raises an event,
and a state answers the event.

| You want | What the state does |
|---|---|
| tell an agent something with its next step | yields a [`HeldLine`](#write-to-an-agent) |
| also start an agent that does nothing | yields a [`WakeLine`](#write-to-an-agent) |
| have it do something before it goes on | is a state of its own, which [holds until that is done](#hold-until-something-is-done) |
| refuse a tool or a command | gives [a rule](#refuse-a-tool-beforehand) |

A sentence in a brief or a message asks for something. An agent may skip it. When it has to happen, write a state.

## A state

A state is a small object that watches one agent. It hears what the agent does, and what happens in the journal, and it
can answer: allow, refuse with a reason, or add a line to what the agent reads. The journal keeps one for each agent.

This one does not let an agent stop while labels it made are not printed. It asks once for each label:

**`src/States/BoxLabelsRootState.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\States;

use App\Engine\Drivers\HookCall;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\BoxLabels\Enums\BoxLabelStatus;
use Domain\BoxLabels\Events\BoxLabelCreated;
use Domain\BoxLabels\Events\BoxLabelUpdated;
use Domain\BoxLabels\Models\BoxLabel;
use Domain\Core\Agents\AgentActorType;
use Generator;
use Override;

/**
 * Asks an agent that wants to stop to print the labels it made first, once for each label.
 */
#[State(AgentActorType::class, 'box_labels.root', isRoot: true)]
final class BoxLabelsRootState extends ActorState implements ToolRuleSource
{
    /**
     * The labels the agent made since it was asked last.
     *
     * @var list<string>
     */
    public array $newLabelIds = [];

    /**
     * Holds new labels while ten of the agent are not printed.
     *
     * @return list<ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): array
    {
        if (count($this->newLabelIds) < 10) {
            return [];
        }

        return ToolRuleData::denyJournalTools(['box_labels_create'], __('box_labels.prompts.print_ten_first'));
    }

    // ----------[ Hooks ]----------

    /**
     * Keeps the agent working while one of those labels is not printed.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        $labels = BoxLabel::query()->withStatuses(BoxLabelStatus::Open)->findMany($this->newLabelIds);

        $this->newLabelIds = [];

        if ($labels->isNotEmpty()) {
            $numbers = $labels->implode('number', ', ');

            yield StateResponse::refuseStop(__('box_labels.prompts.print_first', ['numbers' => $numbers]));
        }
    }

    // ----------[ Events ]----------

    /**
     * Remembers a label the agent made.
     *
     * @param  BoxLabelCreated  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onBoxLabelCreated(BoxLabelCreated $event): array
    {
        $this->newLabelIds[] = $event->labelId;

        return [];
    }

    /**
     * Forgets a label of the agent that changed, such as one that was printed.
     *
     * @param  BoxLabelUpdated  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onBoxLabelUpdated(BoxLabelUpdated $event): array
    {
        $this->newLabelIds = array_values(array_diff($this->newLabelIds, [$event->labelId]));

        return [];
    }
}
```

Name it under `states:` in the domain class. A state is about agents, so name `AgentsDomain::class` under `required:` in
`dependencies()`.

- **`#[State]`** gives it a name that is unique in the whole journal. With `isRoot: true` every agent gets it.
- **Public properties are kept** between two moments. Private ones and the constructor hold services.
- **A method that begins with `on` and takes an event** hears that event. `#[ForActor('actorId')]` says which property
  of the event names the agent it is about, so other agents do not hear it.
- **A method with `#[Hook]`** hears the program of the agent:

| `HookType` | When |
|---|---|
| `SessionStarted`, `SessionResumed`, `SessionEnded` | the agent starts, goes on or ends |
| `PromptSubmitted` | somebody wrote to it |
| `ToolRequested` | it wants to use a tool; refuse one beforehand instead, as below |
| `ToolFinished` | it used a tool |
| `StopRequested` | it wants to stop; you can refuse |
| `NativeStarted`, `NativeStopped` | a helper it started itself |

You answer with `yield`:

| Answer | What it does |
|---|---|
| nothing | the agent goes on |
| `StateResponse::deny('…')` | refuses the tool, with the reason the agent reads |
| `StateResponse::refuseStop('…')` | keeps the agent at work, with what to do first |
| `new ContextLine('…')` | adds a line to what the agent reads |
| a command | runs it |

## Hold until something is done

Give each thing an agent still has to do a state of its own. Your root state yields it, and it leaves once the thing is
done. The small extension, not yours, has a root state that does this for a note that asks a question:

`NotesRootState` of that extension, in part:

```php
#[State(AgentActorType::class, 'test-extension.notes', isRoot: true)]
final class NotesRootState extends ActorState implements ToolRuleSource
{
    /**
     * @return Generator<mixed, HeldLine|QuestionNoteState>
     */
    #[ForActor('actorId')]
    public function onNoteCreated(NoteCreated $event): Generator
    {
        if ($event->actorId === $this->actorId) {
            yield new HeldLine("note:{$event->noteId}", __('test_extension.prompts.note_kept'));

            if ($event->isQuestion) {
                yield new QuestionNoteState();
            }
        }
    }
}
```

And its `QuestionNoteState`:

```php
#[State(AgentActorType::class, 'test-extension.question-note', uniqueBy: new Some([]))]
final class QuestionNoteState extends ActorState
{
    public bool $isAnswered = false;

    #[Override]
    public function isFinished(): bool
    {
        return $this->isAnswered;
    }

    /**
     * @return Generator<mixed, StateResponse>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        yield StateResponse::refuseStop(__('test_extension.prompts.question_note'));
    }

    /**
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onNoteCreated(NoteCreated $event): array
    {
        if ($event->actorId === $this->actorId && ! $event->isQuestion) {
            $this->isAnswered = true;
        }

        return [];
    }
}
```

- **Name both states** under `states:` in your domain class. One that is not named is never kept.
- **`uniqueBy: new Some([])`** keeps one such state for an agent. A second question yields no second one.
- **`isFinished()`** lets the state go.
- **The refusal says what to do next,** and the agent can do it: it has the tool the text names.

### Test it

Test a state on its own. Give the journal what happens, and let the agent stop before and after:

```php
$this->journal->dispatched([
    new ActingAs($agent, new CreateTestNoteCommand(CreateNoteData::new('Where do the boxes go?'))),
    'held' => TurnEnds::of($agent),
    new ActingAs($agent, new CreateTestNoteCommand(CreateNoteData::new('To the attic.'))),
    'free' => TurnEnds::of($agent),
    static function (array $turns): void {
        Assert::assertSame(HookDecision::Deny, $turns['held']->decision);
        Assert::assertNotSame(HookDecision::Deny, $turns['free']->decision);
    },
], function (NotesAssertableJournal $journal): void {
    $journal->assertNotesAre(['Where do the boxes go?', 'To the attic.']);
});
```

The whole test is [`QuestionNoteStateTest`](../../tests/Fixtures/Packages/test-extension/tests/QuestionNoteStateTest.php).
[How such a test works](testing.md#test-that-one-thing-leads-to-another).

### Refuse a tool beforehand

```text
 the agent wants to use a tool
          |
 a small program reads the card of the agent  ->  yes or no, at once
          |
 the journal, behind it:  your states  ->  the event HookCalled  ->  the next card
```

**A listener of `HookCalled` follows a tool, but cannot stop it**: the answer was given already. Only a state refuses one.

Give the tools your state refuses in `toolRules()`. The journal reads them while the agent thinks, so its next tool does
not wait for your code. This one holds new labels while ten of the agent are not printed:

```php
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;

final class BoxLabelsRootState extends ActorState implements ToolRuleSource
{
    /**
     * Holds new labels while ten of the agent are not printed.
     *
     * @return list<ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): array
    {
        if (count($this->newLabelIds) < 10) {
            return [];
        }

        return ToolRuleData::denyJournalTools(['box_labels_create'], __('box_labels.prompts.print_ten_first'));
    }

    /**
     * Forgets a label of the agent that changed, such as one that was printed, so the agent can go on.
     *
     * @param  BoxLabelUpdated  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onBoxLabelUpdated(BoxLabelUpdated $event): array
    {
        $this->newLabelIds = array_values(array_diff($this->newLabelIds, [$event->labelId]));

        return [];
    }
}
```

| Rule | What it does |
|---|---|
| `ToolRuleData::denyJournalTools(['…'], '…')` | refuses these tools of the journal, with the reason |
| `ToolRuleData::deny(ToolConditionData::ofTypes(ToolType::Write), '…')` | refuses every tool of that type |
| `ToolRuleData::allow($condition)` | allows them, whatever the states below say |
| `ToolRuleData::refusedCommands($patterns)` | refuses a written command in a shell tool or `processes_start` |

- **The rules hold until a public property of your state changes.** Do they read something else, such as a setting or a
  table? Name the event that changes it: `#[StaleAfter(BoxLabelUpdated::class)]` on the class.
- **Give a `ToolRequested` method a `ToolRuleSource`.** The Journal refuses to register a state that handles tool
  requests without declaring whether it gives rules. Rust applies the rules before the tool runs.
- **Only following along, such as counting tools?** Use `ToolFinished`. Does your state have a `ToolRequested` method, but
  nothing to say about the next tool? Then add `implements ToolRuleSource` and the trait `HasNoToolRules`. Neither makes
  the agent wait.

### Refuse a written command

Use `new RefusedCommandData('git', ['push', '*', 'main'], $reason)` to refuse that sequence of operands. `*` matches one
operand. Rust skips options and the values of known options.

To let a command through when it has an option, name it in `unlessOptions`, such as `-c` and `--create` on
`['switch', 'main']`: `git switch -c my-branch main` then passes, while `git switch main` and `git switch -C main` do not.
An option counts only after the first word, alone or with its value joined to it, not inside a group such as `-qc`.

**What a rule sees:**

- each part of the line, in a pipe, after `&&`, in a subshell or a substitution, in a shell tool and in `processes_start`;
- commands passed through `env`, `command`, `sudo`, `nice` or `xargs`;
- the line given to `sh`, `bash`, `dash` or `zsh` with `-c`, also as `-lc` or `-ec`, up to three shells deep. When such a
  line cannot be read, as it is a variable, a substitution, broken or deeper, every card with a rule refuses it and asks
  for the command written out.

**A push** is read as Git reads it, for a pattern of program `git` with the words `['push', $remote, $branch]`: the
target of each refspec, with or without `+`, `refs/heads/` or `*`, several at once, `--delete`, `--all` and `--mirror`.
A push that does not name its branch, such as `git push` or `git push origin HEAD`, is refused with a line that asks for
the name.

**What a rule does not see:** aliases of the shell or of Git, settings such as `push.default` or `remote.*.push`, what a
script or another program runs, a line built by `eval` or given to a shell through a pipe or a here-document.

For `gh api`, set `option: new Some('--method')`, `optionValue: new Some('POST')` and
`operandContains: new Some('/releases')` on a pattern with program `gh` and words `['api']`. Use `--field`, `--raw-field`
or `--input` as the required option if the option itself makes the request a write.

### Be careful with a refusal

- **Say what to do**, not only what is wrong. When several states refuse, the agent sees all their reasons in one list.
- **Never refuse the same thing for ever.** An agent that cannot do what you ask then never stops. The example forgets
  the labels after it asked.
- **Ask yourself whether an instruction is enough.** Every state costs time at every step of every agent.

`domain/Skills/src/States/ReadSkillsState.php` is a larger example: it counts the tools an agent uses, and holds them
after a few until it read its skills.

## Write to an agent

Only a state tells an agent something. A domain has one root state, so add the method to yours. Your extension raises an event of its own that names the agent, and its root state
answers it by yielding a line:

```php
#[State(AgentActorType::class, 'box-labels.root', isRoot: true)]
final class LabelsRootState extends ActorState
{
    /**
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('actorId')]
    public function onPrinterFree(PrinterFree $event): Generator
    {
        if ($event->actorId === $this->actorId) {
            $line = __('box_labels.prompts.printer_free', ['number' => $event->number]);

            yield new WakeLine("box_label:{$event->labelId}", $line);
        }
    }
}
```

| What the state yields | What happens |
|---|---|
| `new WakeLine($source, $text)` | the agent gets it with its next step; one that does nothing now starts to work |
| `new HeldLine($source, $text)` | the agent gets it with its next step, and nothing starts |

- **`source` says what it is about.** A newer line of the same source replaces one the agent has not read.
- **`#[ForActor]` names who the event is for,** so no other agent's stack is read for it.
- **A `WakeLine` costs a turn of the agent.** Use it for work, and a `HeldLine` for something it only has to know.
- **To take a line back,** call `AgentsApi::withdrawNotices($actorId, [$source])`.
- **In a test a `WakeLine` would really start an agent.** Hold that back:
  `Queue::fake([Domain\Core\Agents\Jobs\StartWithNotice::class])`.
- Do you write to a user? That is a message: `InboxesApi::send()`.
