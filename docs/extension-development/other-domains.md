# Work with other domains

Your domain can use what other domains have, and they can use yours. Both go through a front door: a few classes that a
domain offers on purpose. What stands behind it can change in any commit, so stay out of it.

| You want | You use |
|---|---|
| read a record of another domain, or let it do something | its [Api](#use-another-domain) |
| start [a chat](#start-a-chat-with-a-new-agent) or [a subagent](#have-an-agent-start-a-subagent), or make [a profile](#make-a-profile-for-agents) | the Api of Chat, Delegation or Profiles |
| do something after something happened there | its [events](commands-and-events.md#a-listener) |
| add a part to something it shows or decides | [one of its contracts](#add-to-another-domain) |
| know what waits for a user, in every domain at once | [what waits for a user](#what-waits-for-a-user) |
| let others use your domain | [an Api of your own](#let-others-use-yours) |
| let others add to your domain | [a contract of your own](#let-others-add-to-yours) |

**Say first that you use it.** Name the other domain in `dependencies()`, as `required:` or as `optional:`. Put
`#[RequiresOptionalDomain]` on each class that needs an optional one. See
[The domains yours stands on](domain-class.md#the-domains-yours-stands-on).

## Use another domain

The front door of a domain is its folder `src/Contracts`. The class that ends in `Api` is the way in. Ask for it in your
constructor.

**`src/Listeners/CreateBoxLabelOfTask.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\BoxLabels\Commands\CreateBoxLabel\CreateBoxLabelCommand;
use Domain\BoxLabels\Data\CreateBoxLabelData;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskEnded;
use Domain\Tasks\TasksDomain;

/**
 * Creates a label with the title of each task that is completed.
 */
#[RequiresOptionalDomain(TasksDomain::class)]
final readonly class CreateBoxLabelOfTask
{
    public function __construct(private TasksApi $tasks, private CommandBus $commands) {}

    /**
     * Creates a label when a task is completed.
     */
    public function handle(TaskEnded $ended): void
    {
        if ($ended->status->isNot(TaskStatus::Completed)) {
            return;
        }

        foreach ($this->tasks->findById($ended->taskId) as $task) {
            $this->commands->dispatch(new CreateBoxLabelCommand(CreateBoxLabelData::new($task->title)));
        }
    }
}
```

Most Apis have the same four methods:

| Method | What it gives |
|---|---|
| `findById($id)` | the record in an `Option`: a box that holds it, or nothing |
| `findOrFailById($id)` | the record, or "not found" |
| `findManyById($ids)` | those records, by their id |
| `findMany($filters)` | the records that fit, such as `TaskFilters::all()->limit(20)` |

You get a record to read, such as a `TaskContract`, and never the model. Some Apis can do something too:
`InboxesApi::send()` writes a message in a chat, and `ChatApi::createDockItem()` keeps a record in sight above its message field.

**An `Option`** is what the journal uses in place of `null`. A `foreach` over it runs once, or not at all, as above.
Other ways: `->map(…)`, `->getOrElse('…')` and `->isDefined()`.

`MessageFilters::inInbox([$firstId, $secondId])->last(50)` reads the newest 50 messages of several chats in one query,
the oldest of them first; `forActor($viewer)` keeps those of the chats the viewer is in.
[`ReadChatsTool`](../../tests/Fixtures/Packages/test-extension/src/Mcp/Tools/ReadChatsTool.php) of the small extension
does it.

`AgentsApi::findWorkMessages` gives what agents and those that started them wrote each other.
`WorkMessageFilters::withChildren(...$agentIds)` reads the messages of several agents in one query, `last($most)` keeps
the newest of them all, and `withReplyFacts()` adds `requestsAnswer()` and `repliesToMessageId()`.
`AgentReadAccess::readableIds($viewer, $agentIds)` says which of the agents the viewer may read.
[`ReadMessagesTool`](../../tests/Fixtures/Packages/test-extension/src/Mcp/Tools/ReadMessagesTool.php) of the small
extension does it.

There are domains without an Api, such as Notes. Then nothing of it is meant for others, except its events.

**A command that calls an Api which changes something needs `#[Atomic]`**, or the journal refuses the call.

**Which doors there are**, with the class whose steps say which records you get. Open that file to see them all:

| You look for | Ask | With |
|---|---|---|
| agents | `Domain\Core\Agents\Contracts\AgentsApi` | [`AgentFilters`](../../domain/Core/Agents/src/AgentFilters.php), such as `::forActors($actorId)` |
| chats and messages | `Domain\Core\Inboxes\Contracts\InboxesApi` | [`InboxFilters`](../../domain/Core/Inboxes/src/InboxFilters.php) and [`MessageFilters`](../../domain/Core/Inboxes/src/MessageFilters.php), such as `::inInbox($id)` |
| tasks | `Domain\Tasks\Contracts\TasksApi` | [`TaskFilters`](../../domain/Tasks/src/TaskFilters.php), such as `::heldBy($actorId)` |
| plans | `Domain\Plans\Contracts\PlansApi` | [`PlanFilters`](../../domain/Plans/src/PlanFilters.php) |
| projects | `Domain\Projects\Contracts\ProjectsApi` | [`ProjectFilters`](../../domain/Projects/src/ProjectFilters.php) |
| questions | `Domain\Questions\Contracts\QuestionsApi` | [`QuestionFilters`](../../domain/Questions/src/QuestionFilters.php), such as `::askedBy($actorIds)` |
| profiles | `Domain\Profiles\Contracts\ProfilesApi` | [`ProfileFilters`](../../domain/Profiles/src/ProfileFilters.php), such as `::forAgent($actorId)` |
| images for agents | `Domain\Toolkits\Contracts\ToolkitsApi` | [`ImageFilters`](../../domain/Toolkits/src/ImageFilters.php) |
| automations | `Domain\Automation\Contracts\AutomationApi` | [`AutomationFilters`](../../domain/Automation/src/AutomationFilters.php) |
| accounts for agents | `App\Engine\Drivers\Accounts\Contracts\AccountsApi` | [`AccountFilters`](../../app/Engine/Drivers/Accounts/AccountFilters.php), such as `::readyFor($actorId)` |

Every one of them also takes `only($ids)`, `except($ids)` and `limit($number)`.

### More than the record itself

Some facts cost an extra read, so you get them only when you ask. How far some plans are, and which tasks they have:

```php
use Domain\Plans\Contracts\PlansApi;
use Domain\Plans\PlanFilters;
use Domain\Plans\PlanStandings;

public function __construct(private PlansApi $plans, private PlanStandings $standings) {}

$filters = PlanFilters::all()->withTasks()->only($planIds);

foreach ($this->plans->findMany($filters, $this->standings) as $planId => $standing) {
    $title = $standing->plan->title;
    $taskIds = $standing->plan->taskIds();
    $isReady = $standing->progress->done === $standing->progress->total;
}
```

- **A step `with…` on the filters** reads more of each record. Without `withTasks()` a plan refuses `taskIds()` with
  `RelationNotSelected`.
- **A second argument of `findMany`** changes what you get for each record. `PlanStandings` gives the plan with its
  `progress`: `done`, `testing` and `total`. `new Ids()` gives only the ids.
- **Say how many you want**, with `only($ids)` or `limit(20)`. The journal refuses filters that could read everything.
- **Ask once for all of them.** Ten plans take as many queries as one, and a find inside a loop takes ten times as many.

A plan read with `withTasks()` also has its phases. Their tasks come from Tasks, one read for all of them:

```php
$phases = $plan->phasesInOrder();                      // id, title, goal, position and taskIds
$tasks = $this->tasks->findManyById($plan->taskIds()); // title, status and holderActorId
```

[`CreateNoteOfPlan`](../../tests/Fixtures/Packages/test-extension/src/Listeners/CreateNoteOfPlan.php) of the small
extension does this after a plan is completed.

### Write a plan

`PlansApi` writes a plan of an agent with its phases and their tasks in one go. In the handler of the command behind a
button:

```php
use Domain\Plans\Enums\PlanApproval;

$tasks = [['title' => __('box_labels.print'), 'brief' => __('box_labels.print_brief')]];
$phases = [['title' => __('box_labels.phase'), 'goal' => __('box_labels.goal'), 'tasks' => $tasks]];

$plan = $this->plans->write(
    $agentActorId,
    __('box_labels.plan'),
    __('box_labels.brief'),
    $projectId,
    $phases,
    PlanApproval::OfSignedInUser,
);
```

- **The plan and its tasks are the agent's.** One thing that cannot be written writes nothing.
- **Only a user approves a plan.** `PlanApproval::OfSignedInUser` hands in the yes of the user who is signed in, in the
  request in which they press your button, and `$plan->approvedByActorId` keeps who it was. From a job, a tool of an
  agent, a console command or without a user the plan waits for approval. Without the argument it waits too.
- **`$projectId`** is the project the tasks are for, or `'none'`.
- **Add to it** with `$this->plans->addPhases($planId, $projectId, $phases, $approval)` and
  `$this->plans->addTasks($planId, $phaseId, $projectId, $tasks, $approval)`. A plan that waits or is approved goes back
  to draft for it and then waits again, so it needs a new yes. Work added to a started plan needs none.
- **Guard your own button.** The Api does not ask who may change the plan.

[`PlanNotesReading`](../../tests/Fixtures/Packages/test-extension/src/Commands/PlanNotesReading/PlanNotesReadingHandler.php)
of the small extension does it.

### Say yes before a plan is written

A user who starts something may approve the plan an agent writes for it later. Keep the id you get:

```php
$approvalId = $this->plans->approveAhead($record);     // in the request of the user's button
$ahead = new Some(['approvalId' => $approvalId, 'subject' => $record]);
$this->plans->write($agentActorId, $title, $brief, $projectId, $phases, ahead: $ahead);
$this->plans->withdrawApproval($approvalId);          // in the request of the user's button
```

- **Only a signed-in user says yes**, by their own action: a post, such as a button. A job, a tool, an automation and
  opening a page are refused. A user, a job or an automation takes it back, never an agent.
- **It holds for one plan:** the first written with it, by an agent that may change the record. A record without a
  policy takes no plan. Pass the project of the record, never one an agent names.
- **`addPhases` and `addTasks` take `ahead:` too.** An approved plan stays approved while the yes stands.
- **Taken back or the record deleted:** the plan waits for a user again, also once it started. No next task starts; what
  runs may finish. A yes of a user who is gone approves nothing more.
- **The plan says whose yes it was and when.** The record is linked when it is searchable and has a page.

[`AllowNotesReading`](../../tests/Fixtures/Packages/test-extension/src/Commands/AllowNotesReading/AllowNotesReadingHandler.php)
of the small extension does it.

### Where a task stands

A task has `endedAt` once it is completed or cancelled, and `waitingSince` while it is blocked. Two more facts are read
for many tasks at once, each only when you ask:

```php
use Domain\Tasks\TaskFilters;
use Domain\Tasks\TaskPlacesInLine;
use Domain\Tasks\TaskWaitWords;

$filters = TaskFilters::heldBy($agentActorId)->notEnded()->limit(20);

$places = $this->tasks->findMany($filters, $this->places); // 1 is next; a task in no line is left out
$words = $this->tasks->findMany($filters, $this->words);   // why it waits, as its page says it
```

- **A place** is that of an open task the journal starts by itself, among the tasks of the agent that has it.
- **`$this->places` and `$this->words`** are `TaskPlacesInLine` and `TaskWaitWords` from your constructor.
- **An open task that is held back has words and no `waitingSince`.**

[`NoteWaitingTasks`](../../tests/Fixtures/Packages/test-extension/src/Commands/NoteWaitingTasks/NoteWaitingTasksHandler.php)
of the small extension does it.

What a task waits for is read the same way. Ask for it with `withWaits()`, and `waits()` gives one
`TaskWaitContract` for each thing:

```php
$filters = TaskFilters::heldBy($agentActorId)->notEnded()->limit(20)->withWaits();

foreach ($this->tasks->findMany($filters) as $task) {
    foreach ($task->waits() as $wait) {
        // $wait->type, $wait->recordId, $wait->until, $wait->isMet, $wait->needsUser
    }
}
```

| Value | What it is |
|---|---|
| `type` | `task`, `question`, `agent`, `message`, `process`, `plan`, `time`, `check` or `user`; an extension can add one |
| `recordId` | the record it waits for, in an `Option`; an agent by its actor id; none for `time`, `check` and `user` |
| `until` | the time of a `time` wait, in an `Option` |
| `isMet` | whether it happened |
| `needsUser` | whether a user has to act: an open question, a message an agent wrote in a chat with a user, a plan or a check awaiting approval, and `user` |

- **A `user` wait** stands for a blocked task with nothing left that opens it, so only a user does.
- **`waits()` without `withWaits()`** throws `RelationNotSelected`.
- **To follow changes,** listen to `Domain\Tasks\Events\TaskUpdated` (a task is blocked or opened) and
  `Domain\Tasks\Events\TaskWaitsChanged` (a task that stays blocked waits for something else). A plan sent for approval
  changes `needsUser` without an event of the task.

### Stop an agent

```php
$this->agents->stop($agentId); // Domain\Core\Agents\Contracts\AgentsApi
```

- **Say what becomes of the work** with `App\Engine\Sessions\Enums\StoppedWork`, as the second argument. `Ended`, the
  default, is the Stop button: the agent is told to leave the work until it is asked for it again, and only a message
  starts it. `Paused` says the work goes on later: nothing tells the agent to leave it, and a line that wakes it starts
  it again. A message it was answering is not owed any more in either case.
- **It does what the Stop button does:** the turn the agent works on stops at its next step. An agent that does nothing is
  left as it is, and it keeps its tasks and its chat.
- **For who may stop it.** The one who acts, a user or an agent, is refused when the button would refuse them. With
  nobody acting, as in a job nobody queued, it is refused too.
- **To start it again after `Ended`, give it work.** Write it a message with `InboxesApi::send()`, or give it a task with
  `TasksApi::assign()`.

[`StopNotesAgent`](../../tests/Fixtures/Packages/test-extension/src/Commands/StopNotesAgent/StopNotesAgentHandler.php)
of the small extension does it.

### Try a start again

```php
$tried = $this->agents->tryStartAgain($agentActorId, $inboxId); // Domain\Core\Agents\Contracts\AgentsApi
```

- **It does what the Try again button in the chat does:** what waits for the agent there is handed over again, and a
  start that failed goes on.
- **It gives `false` when nothing waits** there, such as when somebody else was first. Nothing changes then.
- **For who may write in that chat.** Anybody else is refused, and so is a job nobody queued.
- **Count your own tries.** The door does not stop you from trying a start that fails every time.
- **The command that calls it needs `#[Atomic]`**, as for every door that changes something.

Listen for `Domain\Core\Agents\Events\AgentStartMoved` to hear that a start failed, and read why with
`findAgentStarts`. [`TryNotesAgentStart`](../../tests/Fixtures/Packages/test-extension/src/Commands/TryNotesAgentStart/TryNotesAgentStartHandler.php)
of the small extension tries one again.

### Keep a chat out of the lists

A chat of your extension that no user should archive or delete by hand, such as a supervisor you show on a page of your
own, can stay out of the lists. It is then not in Chats, the tabs, the chat list or a user's search, and archive, rename
and delete are not offered and are refused. Agents may still do them. It opens at its address as before.

Say which it is when you make the chat, with a domain of your extension, and the journal keeps that the chat is yours:

```text
extensionDomain: new Some(LoansDomain::class),
listing: new Some(InboxListing::Unlisted),
```

Change it later with `InboxesApi::changeListing($inboxId, LoansDomain::class, InboxListing::Listed)`. Your extension may change its own chats and a chat
that has no message yet. Any other chat is refused, so give `extensionDomain` to each chat when you may want to
change it later. While your extension is off or uninstalled, its chats stand in the lists again.

[`StartNotesChatHandler`](../../tests/Fixtures/Packages/test-extension/src/Commands/StartNotesChat/StartNotesChatHandler.php)
and [`ChangeNotesChatListingHandler`](../../tests/Fixtures/Packages/test-extension/src/Commands/ChangeNotesChatListing/ChangeNotesChatListingHandler.php)
of the small extension do it.

### Start a chat with a new agent

```php
use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Options\Some;
use Domain\Chat\Contracts\ChatApi;

public function __construct(private AccountsApi $accounts, private ChatApi $chats) {}

$account = $this->accounts
    ->findFirst(AccountFilters::readyFor($actor->actorId()))
    ->getOrThrow(BoxLabelRefused::withoutAccount());

$models = $account->provider->models();

$chat = $this->chats->createChat(
    $account->id,
    __('box_labels.chat'),
    $models->everyday()->key(),
    $models->lowestEffort()->key(),
    message: new Some(__('box_labels.first_message')),
    project: new Some($projectId),
);
```

- **An agent runs on an account.** Take one the user may use, and refuse when there is none. `withoutAccount()` is a
  method you add to [`BoxLabelRefused`](records.md#say-no), like `gone()`.
- **Never write down the name of a model.** Each provider has others: `everyday()`, `cheapest()` and `lowestEffort()`
  give those of this one.
- **`message:` is the first message.** The agent starts to work on it at once. Without one the chat waits for its user.
- **`project:` is the project the agent works in.** Leave it out for a chat without one.
- **`workspace: new Some(WorkspaceMode::Worktree)`** gives an agent on the server a Git worktree of its own, and needs a
  project. `WorkspaceMode` is in `Domain\Projects\Enums`. Read the copy with
  `ProjectsApi::findCheckouts(ProjectCheckoutFilters::forActor($chat->agentActorId))`: each checkout has a `branch` and a
  `status`. End it with `ProjectsApi::endCheckout($projectId, $checkoutId)`. A worktree with unmerged commits or new
  files is kept.
- **`profile:` is the id of the [profile](#make-a-profile-for-agents) the agent works by**, with its brief, access,
  skills and image. The model and effort you give stay the choice. A profile that is not there, or one the journal keeps
  to itself, is refused, and so is any profile while profiles are switched off. Then no chat is made.
- **The chat is one of who works now.** So start it in a command of a user, not in a tool of an agent.
- **You get the chat back:** `$chat->inbox` and `$chat->agentActorId`. Give it back from a command with
  `#[PageCommand(PageAccess::Everyone, PageOutcome::NewRecord)]`, and the chat opens after the button.

[`StartNotesChat`](../../tests/Fixtures/Packages/test-extension/src/Commands/StartNotesChat/StartNotesChatHandler.php)
of the small extension does it, from a step in
[the menu of a project](../../tests/Fixtures/Packages/test-extension/src/Http/Menus/NotesProjectMenuExtension.php).

### Make a project

```php
$project = $this->projects->startRepository($name); // Domain\Projects\Contracts\ProjectsApi
```

- **The journal keeps its files** in a new Git repository, so no folder on the server or a machine is needed.
- **The repository is made after the call.** The project has no files until then.
- **The command that calls it needs `#[Atomic]`**, as for every door that changes something.

[`ProjectWork`](../../tests/Fixtures/Packages/test-extension/src/Support/ProjectWork.php) of the small extension does
it.

### Give a working agent a project

```php
use Domain\Projects\Enums\FolderMode;

$this->projects->giveToChat($projectId, $inboxId);      // as the user: the chat gets the project

$this->current->actingAs($agentActorId, fn () => $this->projects->createCheckout($projectId, FolderMode::Worktree));
```

- **`createCheckout` gives whoever acts its folder,** so act as the agent. `Worktree` and `SeparateCopy` give it a copy
  of its own, `ProjectFolder` the project's folder. A project without files is refused.
- **It takes effect from the agent's next turn.** The agents it starts from then on get the project too.
- **For an agent in Docker.** An agent on a user's machine stays in its own folder.
- **`giveToChat` makes no folder:** only `createCheckout` gives one. `giveToChat` does nothing when an agent acts.
  Guard your own button: the door does not ask who may write in the chat.
- **The command that calls them needs `#[Atomic]`**, as for every door that changes something.

[`ProjectWork`](../../tests/Fixtures/Packages/test-extension/src/Support/ProjectWork.php) of the small extension does
it.

### Read the answers to questions

```php
use Domain\Questions\QuestionFilters;

$filters = QuestionFilters::askedBy($agentActorIds)->answered()->limit(20); // newest question first
$answers = $this->questions->findMany($filters);                           // Domain\Questions\Contracts\QuestionsApi
```

- **You get only what whoever acts may read.**
- **Each question** has `actorId`, `title`, `context` and `answer`, the words as they were written. `answeredByType` says
  `AnswererType::User` or `::Agent`, and `answeredAt` when. A question answered before these were kept has neither.

[`QuestionWork`](../../tests/Fixtures/Packages/test-extension/src/Support/QuestionWork.php) of the small extension does
it.

### Ask to accept or deny what was made

```php
$shows = [['record' => "upload:{$uploadId}", 'name' => 'Logo']];

$question = $this->questions->askAbout($title, $context, $shows);   // Domain\Questions\Contracts\QuestionsApi
$this->questions->showAgain($question->id, $newShows);              // a new version after a denial
```

- **What it shows** is up to eight records by `type:id`: an upload, a document or an artifact that whoever acts may
  read. A picture is at most 10 MB.
- **Without choices a user alone accepts or denies it.**
- **`showAgain` is for the agent that asked, or a user who may change the question,** while it is open or denied. A
  question takes at most twenty versions. A new title or context comes only together with a new version.
- **A file an agent sent with `uploads_create`** goes after a day unless a message or a question names it.
- **The answer** comes with `Domain\Questions\Events\QuestionAnswered`, as for any question. Read the question with
  `findById`: `verdict` says `Accepted` or `Denied`, `reason` why, and `version` which one was looked at.
- **On your own page** its card is the card of any record: read it with `RecordCardReader` and draw it with
  `PageRecordCard`.
- **The command that calls it needs `#[Atomic]`**, as for every door that changes something.

[`QuestionWork`](../../tests/Fixtures/Packages/test-extension/src/Support/QuestionWork.php) of the small extension does
it.

### Withdraw a question

```php
$this->questions->withdraw($questionId, $reason); // Domain\Questions\Contracts\QuestionsApi
```

- **For the agent that asked it, or a user who may change it.** Anybody else is refused, and so is a job nobody queued.
  Act as the agent that asked with `CurrentActor::actingAs()` when its work ends.
- **The reason** is at most 240 characters. The agent that asked reads it when somebody else withdraws its question.
- **What waits for the question goes on,** as when its agent withdraws it.
- **The command that calls it needs `#[Atomic]`**, as for every door that changes something.

[`QuestionWork`](../../tests/Fixtures/Packages/test-extension/src/Support/QuestionWork.php) of the small extension does
it.

### Link two records

```php
use App\Engine\Records\Contracts\LinkWriter;
use App\Engine\Records\RecordReference;

$this->links->link(RecordReference::to(BoxLabel::class, $labelId), RecordReference::to(Task::class, $taskId));
```

- **For any two records,** of your domain or another. Name a model of another domain only as an address, as here.
- **Whoever acts must be allowed to change the first and read the second.** A second record without a policy, such as a
  task, is read by everyone who finds it in search. One that is gone is refused, and so is a first record without a
  policy.
- **A terminal chat** is read by whoever sees its chat.
- **A link they have is kept,** so linking twice is no error.
- **Read them** with `App\Engine\Records\Contracts\LinkReader`.
- **The command that calls it needs `#[Atomic]`**, as for every door that changes something.

[`NoteLinker`](../../tests/Fixtures/Packages/test-extension/src/Support/NoteLinker.php) of the small extension does it.

### Show the conversation of a chat on your page

A page of yours can show one chat as its own page does: messages, marks, the message box and what the agent is doing.

```php
use App\Http\Pages\PageObject;
use Domain\Chat\Contracts\ChatConversations;
use Domain\Chat\Http\Conversation;
use Domain\Chat\Http\Layouts\Concerns\HasConversation;

final class LoanChatPage extends PageObject
{
    use HasConversation;

    #[Hidden, FromContainer(ChatConversations::class)]
    public ChatConversations $conversations;

    protected function conversationShown(): Conversation
    {
        return $this->conversations->of($this->request->chatId());
    }
}
```

- **`of()` takes the id of the inbox** and is for the viewer. A chat they may not see is not found.
- **The values are those of the chat's page**, and stay live. In Vue hand them to `ChatConversation` of
  `@domain/chat/exports/ChatConversation.vue`.
- **Add `#[Dialog(MarkDialog::class)]`** to the page, so a mark opens.

[`NotesChatPage`](../../tests/Fixtures/Packages/test-extension/src/Http/Pages/NotesChatPage.php) of the small extension
does it, with [its Vue page](../../tests/Fixtures/Packages/test-extension/resources/js/pages/test-notes/Chat.vue).

### Show a document beside your page

```php
use Domain\Documents\Contracts\DocumentsApi;
use Domain\Documents\DocumentFilters;

$found = $this->documents->findMany(DocumentFilters::all()->withoutReports()->limit(30)); // the newest first
$document = $this->documents->findFirst(DocumentFilters::all()->only($id)->withText());
$reading = $document->getOrThrow(new NotFoundHttpException())->reading($this->numbers); // RecordNumberWriter
```

- **A find gives only what the viewer may read**, so another person's draft is never there.
- **The text comes with `withText()` alone.** Without it `reading()` is refused.
- **Send `reading()` as a value** and draw it with `DocumentReading` of `@domain/documents/exports/DocumentReading.vue`,
  as `:record`. Its slot `actions` takes your buttons, such as one that opens `$document->address()`.
- **Put it in the panel of `PagePanelLayout`** from `@layouts`, with `width="50%"` for half of the page. A width that a
  user dragged it to wins.

[`NotesDocumentPage`](../../tests/Fixtures/Packages/test-extension/src/Http/Pages/NotesDocumentPage.php) of the small
extension does it, with [its Vue page](../../tests/Fixtures/Packages/test-extension/resources/js/pages/test-notes/Documents.vue).

### Give an agent a program

```php
$this->toolkits->addProgramFor($agentActorId, 'jq', $userActorId); // Domain\Toolkits\Contracts\ToolkitsApi
```

- **The agent gets an image of its own:** what it has now with that entry added, built. Images others use stay as they
  are. It starts on the new one once that is built.
- **Only a toolkit or tool of the built-in catalogue**, by its key. One somebody made and an install step are refused.
- **An image holds toolkits.** For a tool, the smallest built-in toolkit that holds it is added, with its other programs.
- **A user has to allow it.** Give the actor id of the user; an agent's is refused, and so is a user who may not change
  that agent. An agent on a user's own machine is refused, as it uses no image.
- **Listen for `Domain\Toolkits\Events\AgentProgramAnswered`.** It has `agentActorId`, `program`, `allowedByActorId`
  and `failure`, which is none once the agent has the program. It is also raised for one it has already.
- **Asking twice builds once.** After a failure, asking again builds again.

Keep the yes of the user yourself: a setting of yours with `SettingDeclaration::switch`, which only a user flips, and a
listener of `SettingUpdated` that records who did. That yes is not one for everybody: before you pass it on, refuse
whoever asks and may not change the agent, with `Domain\Core\Agents\Contracts\AgentChangeAccess`. [`KeepProgramAllowance`](../../tests/Fixtures/Packages/test-extension/src/Listeners/KeepProgramAllowance.php)
and [`RequestNotesProgram`](../../tests/Fixtures/Packages/test-extension/src/Commands/RequestNotesProgram/RequestNotesProgramHandler.php)
of the small extension do it. Name `ToolkitsDomain` under `dependencies()`.

### See that an agent waits for a free place

Only so many agents work at once. One whose turn has to wait says so on its start:

```php
$waiting = $this->agents->findAgentStarts(AgentStartFilters::forActors(...$actorIds)->waitsForPlace());
$messages = $this->agents->findTurnDeliveries(TurnDeliveryFilters::forActors($actorIds));
```

The first gives the starts that wait, also of a turn that is held back. The second gives, for each agent, its newest
messages that still wait to be handed over, in whatever chat.

Listen for `Domain\Core\Agents\Events\AgentStartCreated` and `AgentStartMoved` to hear when it changes; both name the
agent in `actorId`. [`NoteAgentWaiting`](../../tests/Fixtures/Packages/test-extension/src/Listeners/NoteAgentWaiting.php)
does it. This is for agents whose turns the journal runs on the server.

### Move a branch of a project

`ProjectsApi::moveBranch($projectId, $branch, $fromCommit, $toCommit)` moves a branch a step forward without an agent.
Give both commits as whole ids. It gives you the id of the move at once; Git runs afterwards, on the files of the project:
on the server, or on the user's machine for a linked folder where agents may work.

Listen for `Domain\Projects\Events\ProjectBranchMoveAnswered` to hear what came of it. It has your `moveId`, the branch,
both commits and an `outcome` of `Domain\Projects\Enums\BranchMoveOutcome`:

| Outcome | What happened |
|---|---|
| `Moved` | the branch stands on the new commit |
| `ChangedSince` | the branch is no longer on the commit you expected |
| `NotForward` | the new commit does not come after the expected one |
| `LooseChanges` | the folder stands on the branch, and files that are not committed are in the way |
| `CheckedOutElsewhere` | another worktree of the repository stands on the branch |
| `Unreachable` | the machine or folder could not be reached, so nothing was done |
| `Failed` | Git could not do it or did not say what it did, so read the branch before you try again |

Only `Moved` changes anything. When the folder stands on the branch, its files go along, as with `git merge --ff-only`;
changes that are not in the way stay. A connected machine holds no branch of a project, only the copies of its agents.

[`ProjectWork`](../../tests/Fixtures/Packages/test-extension/src/Support/ProjectWork.php) asks, and
[`NoteBranchMove`](../../tests/Fixtures/Packages/test-extension/src/Listeners/NoteBranchMove.php) keeps the answer. The
listener needs `ProjectsDomain` under `dependencies()`.

### Make a profile for agents

A profile says what an agent does and what it may use. Make one in the handler of a command:

```php
use Domain\Profiles\Data\ProfileAccessData;

$models = $provider->models();

$profile = $this->profiles->create([
    'name' => __('box_labels.writer.name'),
    'driver' => $provider,
    'model' => $models->everyday()->key(),
    'brief' => __('box_labels.writer.brief'),
    'effort' => $models->lowestEffort()->key(),
    'access' => ProfileAccessData::ofReader(),
]);
```

- `$this->profiles` is `Domain\Profiles\Contracts\ProfilesApi`, and `$provider` is that of an account:
  `$account->provider`.
- **`access()` starts from one of three.** `ProfileAccessData::ofNewProfile()` is what a new profile on the page has: it
  uses everything, and starts no other agent. `ProfileAccessData::ofReader()` changes no file. `$other->access` is that
  of a profile you found with `findById()`.
- **You can say it exactly** with `ProfileAccessData::from(['folders' => ['docs'], 'canStartAgents' => true])`. An empty
  list leaves everything of its sort open.
- **The profile belongs to who works now**, and shows in their list as any other. Keep its id when you need it again.
- **Two profiles may have the same name.** Nothing is refused, so look yourself when that would confuse somebody.
- **Change or delete it** with `$this->profiles->update($profile->id, ['name' => 'Labels'])`, which leaves what you
  do not give, and `$this->profiles->delete($profile->id)`.
- **The values are checked.** One that does not hold is refused at its key, so a form can send what it posted as it is.
  The doc comment of `ProfilesApi` names every key.
- **Put an agent on it** with `$this->profiles->addAgent($profile->id, $agentActorId)`.

[`NotesProfile`](../../tests/Fixtures/Packages/test-extension/src/Profiles/NotesProfile.php) of the small extension is
one that is made from another profile.

### Have an agent start a subagent

An agent hands a job to a subagent with a tool. Yours can do that too, with the words your domain writes for it. In the
handler of the command behind your tool:

```php
$this->delegation->dispatchAgent(
    $data->profile,
    __('box_labels.checker.role'),
    __('box_labels.checker.work', ['title' => $label->title]),
);
```

- `$this->delegation` is `Domain\Delegation\Contracts\DelegationApi`, and Delegation can be switched off: name it in
  `optional:`, and mark the command, its handler and the tool with `#[RequiresOptionalDomain(DelegationDomain::class)]`.
- **It works in a tool of an agent only.** The agent that uses your tool becomes the one the subagent works for. A button
  of a user is refused: start [a chat](#start-a-chat-with-a-new-agent) there.
- **Mark the tool with `#[StartsAgent]`.** An agent whose profile starts no other agent is then not offered it.
- **The same work gives the same subagent.** A tool that is called twice by mistake starts one. For a second one with the
  same words give another `requestKey:`.
- **`task:` gives it a task**, by the id of the task. `model:` and `effort:` replace those of the profile.
- **The agent hears of it by itself.** The answer of the subagent comes in the inbox the two share.
- **`handle()` gives nothing back**, as in every class you mark for an optional domain: nobody may wait for an answer that
  can be off. The tool then answers "Done.". Can your extension do nothing without subagents? Then name Delegation in
  `required:` and leave the marks out. Your command may then give back what `dispatchAgent()` gives: the `agentId` of the
  subagent and the `inboxId` of that inbox.

[`StartNotesReader`](../../tests/Fixtures/Packages/test-extension/src/Commands/StartNotesReader/StartNotesReaderHandler.php)
of the small extension does it, with
[its tool](../../tests/Fixtures/Packages/test-extension/src/Mcp/Tools/StartNotesReaderTool.php).

From a job or a listener no agent works, so name the one the subagent works for:
`DelegationApi::dispatchFor($parentActorId, $profileId, $role, $work, $requestKey)`. That agent must be allowed to start
others. The subagent works in the place of its last run, and the same `requestKey` gives the same subagent again.

### Change a task

`TasksApi::change($taskId, title: new Some('…'), priority: new Some(30))` changes the words and the priority you give, and
leaves the rest. `TasksApi::complete($taskId, $outcome)` marks a task done, also a blocked one, whose wait then goes with
it. `TasksApi::cancel($taskId, $reason)` cancels a task. Both are refused to who may not work on the task. The event
`TaskUpdated` says `isReopened` when the change opened a task that had ended.

### Share a record with an agent

An agent reads an artifact, and finds most other records, only when it made them or they were shared with it.
`Domain\Core\Agents\Contracts\AgentsApi` shares one record with one agent, and takes it back when the work ends:

```php
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;

public function __construct(private AgentsApi $agents) {}

$record = new RecordReference('artifact', $artifactId);

$this->agents->shareRecord($record, $agent->actorId);
$this->agents->endRecordShare($record, $agent->actorId);
```

Both act for whoever works now, who has to have the record or stand above the agent that has it, or be a user. A
colleague of the agent that made it may do neither.
[`LentRecord`](../../tests/Fixtures/Packages/test-extension/src/Support/LentRecord.php) of the small extension does it.

`handOverRecord` gives a document, note or plan to another agent for good, such as when the next agent gets the work:

```php
$this->agents->handOverRecord(new RecordReference('document', $documentId), $next->actorId);
```

It acts for whoever works now, so call it with `CurrentActor::actingAs($leadActorId, …)` for the lead above both. It is
refused for a record that one does not have, and for an id no agent has. Nothing happens when the agent has it already.
[`PassedOnRecord`](../../tests/Fixtures/Packages/test-extension/src/Support/PassedOnRecord.php) does it.

## Add to another domain

Some domains leave a place open. They name an interface, and show or ask every class that has it. You write such a class,
and name it in `extensions:` of your domain class.

You saw two already: the [item in a menu](pages.md#an-item-in-a-menu) and the
[part of the overview](agents.md#the-overview). [The list of all contracts](reference.md#contracts-you-can-add-to) has
the others.

This one belongs to Tasks. It keeps a task from being done as long as there is something to print:

```php
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\BoxLabels\Enums\BoxLabelStatus;
use Domain\BoxLabels\Models\BoxLabel;
use Domain\Tasks\Contracts\TaskEndGuard;
use Domain\Tasks\Dto\TaskHold;
use Domain\Tasks\TasksDomain;
use Override;

/**
 * Keeps agents from marking a task done while there are labels to print. A user may always mark one done.
 */
#[RequiresOptionalDomain(TasksDomain::class)]
final readonly class PrintLabelsFirst implements TaskEndGuard
{
    #[Override]
    public function endHoldOf(string $taskId, Actor $actor): Option
    {
        $isFree = BoxLabel::query()->withStatuses(BoxLabelStatus::Open)->doesntExist();

        if ($isFree || new UserActorType()->includes($actor)) {
            return new None();
        }

        return new Some(new TaskHold(__('box_labels.print_first')));
    }
}
```

- **It is asked at every change to Done**: from the page, the tool of an agent, a script and your own code. Whoever tries
  reads your reason.
- **Cancelling is never asked**, so a task can always be ended.
- **`TaskHold` takes a second text**, in a `Some`: what an agent does about it. Only agents read that one.
- **Hold back the start** with `TaskStartGuard` in the same way. It has a second method, `heldIds`, which gives the held
  ones of many tasks with one query: the journal asks it before it starts a task by itself.

## What an agent may send

Implement [`AgentMessageGuard`](../../domain/Core/Inboxes/src/Contracts/AgentMessageGuard.php) and name it under
`extensions` to refuse what an agent writes. Each method gives nothing, or a text that names the right way; the agent
reads that text as the refusal.

```php
public function refusalOf(string $writerId, string $inboxId): Option
{
    return $this->isDesk($inboxId) ? new None() : new Some(__('desk.write_at_the_desk'));
}
```

- **`refusalOf` is asked before a message of an agent is saved**, however it was written: a tool, a reply command, the
  final words of a turn, an automation or a script. `refusalToOpen` and `refusalToAdd` are asked when an agent makes an
  inbox or adds someone to one.
- **It is never asked for what a user writes, nor for what the journal writes.**
- **Words nobody was answered about are not lost in silence**: the agent reads the reason at its next tool.
- **To keep a list of refusals**, listen to `AgentMessageRefused`: who, the `memberIds` of the inbox, which inbox, the
  reason and the words (`body`). A first message to somebody has no inbox yet and still has both. It arrives also when
  the change around the message is undone.

## What waits for a user

Questions without an answer, plans that await approval, plugins an agent proposes: many domains have records that go no
further until a user answers. The journal gives them all in one list, whether a chat shows them or not:

```php
use App\Engine\Records\Contracts\WaitingRecordReader;
use App\Engine\Records\WaitingRecordFilters;

public function __construct(private WaitingRecordReader $waiting) {}

$records = $this->waiting->findMany(WaitingRecordFilters::for($viewer)->limit(20));
```

You get the record that waits longest first. Each has:

| Value | What it is |
|---|---|
| `record` | its type and id |
| `title`, `address` | what it is called, and the page that opens it |
| `icon` | the icon of its sort, such as that of a plan |
| `since` | from when it waits |
| `place` | the chat or other record it stands in, in an `Option` |
| `askerActorId` | who waits for the answer, in an `Option` |

- **A user gets only what they may answer.** An agent gets nothing.
- **Only some of them:** `->ofTypes(Plan::class, Question::class)`.
- **Only what some agents asked:** `->askedBy(...$actorIds)`, applied before the limit, as
  [`NotesAgentPage`](../../tests/Fixtures/Packages/test-extension/src/Http/Pages/NotesAgentPage.php) does. Without any
  actor you get nothing.
- **Without a limit** you get the first 50.
- **On a page that keeps up**, give the value a `PageReader` and let its `reloadSignals()` return
  `$this->waiting->reloadSignals()`. The page then reads the value again after the events of every domain.
  [`WaitingCountReader`](../../tests/Fixtures/Packages/test-extension/src/Http/Resolvers/WaitingCountReader.php) of
  the small extension does it.

**Your own records can wait too.** They then stand in that list, and a chat where one is docked shows that it needs its
user. Write a class on `WaitingQuerySource`, and name it in `extensions:`:

```php
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\Dto\WaitingRecord;
use App\Engine\Records\Dto\WaitingViewer;
use App\Engine\Records\RecordReference;
use App\Engine\Records\WaitingQuerySource;
use App\Enums\Icon;
use Domain\BoxLabels\Enums\BoxLabelStatus;
use Domain\BoxLabels\Events\BoxLabelEvent;
use Domain\BoxLabels\Models\BoxLabel;
use Override;

/**
 * The labels an agent made, which wait until a user prints them.
 *
 * @extends WaitingQuerySource<BoxLabel>
 */
#[ForRecord(BoxLabel::class)]
#[ReloadSignal(BoxLabelEvent::class)]
final readonly class WaitingLabelSource extends WaitingQuerySource
{
    #[Override]
    protected function waiting(): ModelQuery
    {
        return BoxLabel::query()->withStatuses(BoxLabelStatus::Open);
    }

    #[Override]
    protected function answerableBy(WaitingViewer $viewer, ModelQuery $waiting): ModelQuery
    {
        return $waiting->forActorIds($viewer->actorIds);
    }

    #[Override]
    protected function askedBy(ModelQuery $waiting, array $actorIds): ModelQuery
    {
        return $waiting->forActorIds($actorIds);
    }

    #[Override]
    protected function entryOf(RootModel $record): WaitingRecord
    {
        return new WaitingRecord(
            RecordReference::of($record),
            $record->title,
            Icon::Lines,
            route('box-labels.show', $record->id),
            $record->created_at,
        );
    }
}
```

`$viewer->actorIds` holds the user and all of their agents, so what an agent of yours made waits for you. The journal puts
the list in order and keeps to the limit. Does it take more than a query to know what waits? Then write
`WaitingRecordSource` yourself, and look at only so many records.

## Let others use yours

You need this only when another extension wants to use yours. Offer little: what you offer, you have to keep.

The front door is an interface, with the class behind it. Each method is a general find, or does one command:

**`src/Contracts/BoxLabelsApi.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Contracts;

use App\Engine\Domains\Contracts\DomainApi;
use Domain\BoxLabels;
use Domain\BoxLabels\Resources\BoxLabelResource;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The labels, as other domains reach them.
 */
#[Scoped]
#[Bind(BoxLabels\BoxLabelsApi::class)]
interface BoxLabelsApi extends DomainApi
{
    /**
     * Makes a label for what is in the box.
     */
    public function create(string $title): BoxLabelResource;
}
```

**`src/BoxLabelsApi.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\BoxLabels\Commands\CreateBoxLabel\CreateBoxLabelCommand;
use Domain\BoxLabels\Data\CreateBoxLabelData;
use Domain\BoxLabels\Resources\BoxLabelResource;
use Override;

/**
 * Makes labels for other domains.
 */
final readonly class BoxLabelsApi implements Contracts\BoxLabelsApi
{
    public function __construct(private CommandBus $commands) {}

    #[Override]
    public function create(string $title): BoxLabelResource
    {
        return $this->commands->dispatch(new CreateBoxLabelCommand(CreateBoxLabelData::new($title)));
    }
}
```

`#[Bind]` tells the journal which class to give, and `#[Scoped]` has a request make it once, however many classes use it.
So keep nothing in it of who asks. A change goes through your command, so the same rules hold for everybody.
What comes out is a resource, never a model.

Your events are a part of the front door too: anybody can listen to them. Leave a property of an event as it is once
others use it.

## Let others add to yours

Make an interface, and ask every class that has it:

**`src/Contracts/BoxLabelGuard.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Contracts;

use App\Engine\Options\Option;

/**
 * What another domain adds that can hold a new label back.
 */
interface BoxLabelGuard
{
    /**
     * Why no label can be made for this now; none when it can.
     *
     * @param  string  $title
     * @return Option<string>
     */
    public function refusalOf(string $title): Option;
}
```

A handler refuses nothing itself, so a class of its own reads the guards:

**`src/Support/BoxLabelGuardValidator.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Support;

use App\Engine\Domains\Contracts\Journal;
use Domain\BoxLabels\Contracts\BoxLabelGuard;
use Domain\BoxLabels\Exceptions\BoxLabelRefused;

/**
 * Asks what other domains hold a new label back for.
 */
final readonly class BoxLabelGuardValidator
{
    public function __construct(private Journal $journal) {}

    /**
     * Refuses a label that another domain holds back.
     */
    public function validate(string $title): void
    {
        foreach ($this->journal->extensions()->implementing(BoxLabelGuard::class)->make() as $guard) {
            foreach ($guard->refusalOf($title) as $reason) {
                throw BoxLabelRefused::heldBack($reason);
            }
        }
    }
}
```

**`src/Commands/CreateBoxLabel/CreateBoxLabelHandler.php`**

```php
<?php

declare(strict_types=1);

namespace Domain\BoxLabels\Commands\CreateBoxLabel;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\BoxLabels\Data\CreateBoxLabelData;
use Domain\BoxLabels\Models\BoxLabel;
use Domain\BoxLabels\Support\BoxLabelGuardValidator;

#[Handles(CreateBoxLabelCommand::class)]
final readonly class CreateBoxLabelHandler extends CommandHandler
{
    public function __construct(private BoxLabelGuardValidator $guards) {}

    /**
     * Creates the label, unless another domain holds it back.
     */
    public function handle(Actor $actor, CreateBoxLabelData $data): BoxLabel
    {
        $this->guards->validate($data->title);

        return BoxLabel::create($actor, $data);
    }
}
```

The refusal gets the reason of the other domain as it is. Add it to
[`BoxLabelRefused`](records.md#say-no):

```php
/**
 * Another domain holds the label back, for the reason it gives.
 */
public static function heldBack(string $reason): self
{
    return new self('box_label.held_back', $reason);
}
```

`Journal::extensions()` holds what every running domain named in `extensions:`. `implementing()` keeps the classes with
your interface, and `make()` makes them.

An extension that wants to add to yours requires your package in its own `composer.json`, and your domain in
`dependencies()`. Both then stand in `config/journal.php` of the copy that uses them.

## Ask what only a user may answer

A question can be asked so that no agent can answer it, not the one that asked and none above it: `questions_create` with
`answerer: user`. It can't be changed once asked, and only the agent that asked can withdraw it, which is no answer. Listen
to `Domain\Questions\Events\QuestionAnswered` for the outcome: `isAnsweredByUser` says that a user gave it, and
`QuestionResource::$answerer` says who may.
