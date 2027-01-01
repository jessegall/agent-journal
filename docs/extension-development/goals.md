# Give agents goals

A goal is work an agent holds or can take, such as a task or a loan. When your domain registers goals, the journal:

- offers your work to a free agent,
- holds the agent to it when it wants to stop,
- wakes the agent for it, and starts it again after a crash,
- lists it in the agent's overview.

The example is Loans of `tests/Fixtures/Packages/test-library`: somebody asks for a book back, and an agent sees to it.
For tickets, read `Ticket` for `Loan`.

## The words

| Word | Meaning |
|---|---|
| holder | the agent that has the work |
| holder revision | a number that goes up each time the holder changes, so an old offer or message no longer counts |
| priority | 0 to 50, 20 is normal, 40 and higher goes first |
| active | the agent can go on with it now |
| paused | it waits, with a reason |

## Step 1: depend on Agents

Name `AgentsDomain` in the `required:` list of `dependencies()`. See [The domain class](domain-class.md).

## Step 2: keep the fields

Add them to your table in a new migration, with an index on the holder:

```php
$table->ulid('holder_actor_id')->nullable();
$table->integer('holder_revision')->default(0);
$table->integer('priority')->default(20);
$table->boolean('is_requested')->default(false);
$table->string('pause_reason', 200)->nullable();
$table->timestampTz('returned_at')->nullable();
$table->index(['holder_actor_id', 'id']);
```

A ticket has `closed_at` where a loan has `returned_at`, and `is_requested` says whether somebody still wants it done.

## Step 3: say what the record is

Your model implements `Goal`, which gives its priority. `HasPriority` reads the column `priority`. `ConditionalGoal` is
for work that may stop being wanted: when `isNeeded()` says no, it is no goal any more.

```php
use App\Engine\Goals\Concerns\HasPriority;
use App\Engine\Goals\Contracts\ConditionalGoal;
use App\Engine\Goals\Contracts\Goal;

final class Loan extends RootModel implements ConditionalGoal, Goal
{
    use HasPriority;

    public function isNeeded(): bool
    {
        return $this->is_requested;
    }
}
```

Both methods run for many records at once: ask the database nothing in them.

Change the holder through the model only, and raise the holder revision each time. See `give()`, `release()` and
`returnBy()` in `domain/Loans/src/Models/Loan.php`.

## Step 4: tell the journal about the goals

Write one class that implements `GoalSource`, and name it in `extensions` of `#[Registers]`. The example is
`domain/Loans/src/Support/LoanGoalSource.php`. It has four methods.

**`items()`** gives the goals the agents hold now, in the order an agent takes them. Read all actors at once:

```php
public function items(array $actorIds): array
{
    $held = Loan::query()->heldByAnyOf($actorIds)->unreturned()->mostPressingFirst()
        ->limit(QueryLimit::RECORD_LIMIT)
        ->get();

    return $held->map(static fn (Loan $loan): GoalItem => LoanGoal::of($loan)->item)->values()->all();
}
```

Each goal is a `GoalItem`. A class of your own makes it from the record, so the source and the state read the same
words: see `domain/Loans/src/Dto/LoanGoal.php`.

```php
public static function of(Loan $loan): self
{
    $values = [
        'title' => $loan->title,
        'id' => $loan->id,
    ];

    $sentence = self::promptFor($loan);

    $item = new GoalItem(
        actorId: $loan->holder_actor_id->get(),
        record: RecordReference::to(Loan::class, $loan->id),
        goal: $loan,
        holderRevision: $loan->holder_revision,
        sentence: $sentence,
        name: $loan->title,
        priority: $loan->priority(),
        isActive: $loan->pause_reason->isEmpty(),
        label: new Some(__('test_library_loans.goal.label', $values)),
        brief: new Some(__('test_library_loans.goal.brief', $values)),
        waitReason: $loan->pause_reason->map(strval(...)),
        restartWords: new Some($sentence),
        ownerActorId: $loan->requester_actor_id->map(strval(...)),
        listingTool: new Some(IndexLoansTool::NAME),
    );

    return new self($item);
}
```

| Field | What the agent gets of it |
|---|---|
| `sentence` | what to do and with which tool; `GoalItem::NAME_PLACE` is where the name goes |
| `label` | the short name in a list |
| `brief` | the whole work, given once |
| `waitReason` | why it is paused; a paused goal is not active |
| `status` | a word such as Started, when your records have one |
| `restartWords` | what an agent hears after a crash; leave it out and it is not started again |
| `listingTool` | your tool that lists the records, named when the overview has too many to show |

A goal with `isActive: false`, `restartWords` and no `waitReason` lets its agent stop, and still brings it back after a
crash. That suits a lead that waits for the work of others: it may end its turn, and it is not lost.

The words come from your language file:

```php
'goal.brief' => 'Check the return of :title and record the receipt on loan :id.',
'goal.label' => 'Loan · :title',
'prompts.return_loan' => 'See :title returned, then call test_library_loans_return (test_library_loan::id).',
```

**`bestFor()`** offers a free agent the best work it may take. Check here who may take what:

```php
public function bestFor(string $actorId): Option
{
    if ($this->settings->isOn(self::AGENTS_CHOOSE) || $this->projects->projectOf($actorId)->isDefined()) {
        return new None();
    }

    $free = Loan::query()->free()->wanted()->unreturned()->notLeftBy($actorId)->mostPressingFirst()
        ->limit(QueryLimit::RECORD_LIMIT)
        ->get()
        ->first(GoalCondition::isMet(...));

    return Option::fromValue($free)->map(self::offerOf(?, $actorId));
}
```

`offerOf()` gives a `GoalOffer`:

```php
return new GoalOffer(
    source: self::class,
    record: RecordReference::to(Loan::class, $loan->id),
    actorId: $actorId,
    giverActorId: $loan->requester_actor_id->getOrElse($loan->actor_id),
    holderRevision: $loan->holder_revision,
    priority: $loan->priority(),
    isAssigned: false,
    isOrdered: false,
);
```

**`grant()`** dispatches one command of your own that gives the work. Say no when it can no longer be given:

```php
public function grant(GoalOffer $offer): bool
{
    $command = new GrantLoanCommand($offer->record->id, $offer->actorId, $offer->holderRevision);

    return $this->commands->dispatch($command);
}
```

The command checks again that the record is free and unchanged, as another may have taken it:

```php
public function handle(GrantLoanCommand $command): bool
{
    $offered = Loan::query()->free()->wanted()->unreturned()->whereKey($command->loanId)
        ->asOfRevision($command->holderRevision);

    foreach ($offered->option()->filter(GoalCondition::isMet(...)) as $loan) {
        $loan->give(GiveLoanData::new($command->actorId));

        return true;
    }

    return false;
}
```

**`activeAmong()`** says which of the actors work on one of yours now.

When new work becomes free, tell the journal, so it looks for an agent:

```php
$this->agents->freeGoalsChanged(RecordReference::to(Loan::class, $loan->id));
```

## Step 5: hold the agent to it

Two states do this: one that keeps the agent from stopping, and the root of your domain that starts it and wakes the
agent. Name both in `states` of `#[Registers]`. Read [Drive an agent with states](states.md) first.

The journal's `GoalState` does the reminding. You say which source it reads, and when to forget a goal:

```php
#[State(AgentActorType::class, 'test-library-loans.return', uniqueBy: new Some([]))]
final class LoanGoalState extends GoalState
{
    #[ForActor('actorId')]
    public function onLoanReturned(LoanReturned $event): array
    {
        if ($event->actorId === $this->actorId) {
            $this->forgetGoal(RecordReference::to(Loan::class, $event->loanId));
        }

        return [];
    }

    protected function itemSource(): string
    {
        return LoanGoalSource::class;
    }
}
```

The root starts it when the agent stops with a loan, and wakes the agent for a loan it was given:

```php
#[Hook(HookType::StopRequested)]
public function onStopRequested(HookCall $call): Generator
{
    if ($this->frames->holdersOf(LoanGoalState::class, [$this->actorId]) !== []) {
        return;
    }

    if (Loan::query()->heldByAnyOf([$this->actorId])->unreturned()->exists()) {
        yield new StartWithHook($this->states->build(LoanGoalState::class, [], $this->actorId));
    }
}

#[ForActor('actorId')]
public function onLoanGiven(LoanGiven $event): Generator
{
    if ($event->actorId !== $this->actorId || ! $event->needsWake) {
        return;
    }

    foreach (Loan::findById($event->loanId) as $loan) {
        $isCurrent = $loan->holder_revision === $event->holderRevision && $loan->pause_reason->isEmpty();

        if ($isCurrent && GoalCondition::isMet($loan)) {
            $record = RecordReference::to(Loan::class, $loan->id);

            $instruction = LoanGoal::of($loan)->instruction();

            yield WakeLine::about($record, $instruction);
        }
    }
}
```

Tell the holder once when its work is no longer wanted, with a
`HeldLine`: see `onLoanRequestCancelled()` in `domain/Loans/src/States/LoansRootState.php`.

## Give work back

A deleted agent may not keep your work, and a cleaned up one only keeps what it began. Listen to `AgentDeleted` and
`AgentDismissed` in `listeners()`, free that work, and call `freeGoalsChanged()` for each record. Keep a column that says
whether work started. See `domain/Loans/src/Listeners/ReleaseLoansOfGoneAgent.php`.

## Step 6: test it

Give an agent a loan, let it try to stop, and check that the first stop is refused and the next passes. The whole test
is `domain/Loans/tests/States/LoanGoalStateTest.php`. Its main part:

```php
$refused = $this->stop($agent, false);
$passed = $this->stop($agent, true);

$this->assertSame(HookDecision::Deny, $refused->decision);
$this->assertNotSame(HookDecision::Deny, $passed->decision);
```

## More, when you need it

Each is one more interface on your source. Leave out what you do not need.

| You want | Add | Method |
|---|---|---|
| be told when no agent may take a goal | `NobodyCanTakeSource` | `noteNobodyCanTake()`: note it on the record and say yes only that once |
| take back work an agent left open | `SettledGoalSource` | `settle()` wakes it once, then takes the work back; `takeBackUnbegun()` |
| give the work to another after a crashed agent does not come back | `TakenOverGoalSource` | `takeOver()` |
| say how much comes before a goal | `PositionedGoalSource` | `standingsOf()`: one query for all holders |

The journal asks `noteNobodyCanTake()` when you call `freeGoalsChanged()`. So call it too when the last agent that could
take your work is gone: listen to `AgentDeleted`, `AgentDismissed` and `AgentUpdated`. See
`domain/Loans/src/Listeners/NoteLoansNobodyCanTake.php`.

### A message about a goal

When your domain starts an agent for a goal and sends it a message about it, pass the record as `origin` to
`AgentsApi::assign()`. The message then pauses with the goal, and counts once with it. When the goal is done, file it as
the report with `AgentsApi::completeBrief()`. See `domain/Loans/src/Support/LoanBrief.php`.

### Pausing a goal

A paused goal is not handed out. When its pause ends, offer it if it is free; otherwise wake its holder unless a brief
already covers it. The root state of Loans does that with:

```php
#[ForActor('holderId')]
public function onLoanPauseChanged(LoanPauseChanged $event): Generator
{
    if ($event->holderId->select($this->actorId)->isEmpty()) {
        return;
    }

    foreach (Loan::findById($event->loanId) as $loan) {
        if (! $loan->isHeldBy($this->actorId) || $loan->pause_reason->isDefined() || ! GoalCondition::isMet($loan)) {
            continue;
        }

        $record = RecordReference::to(Loan::class, $loan->id);
        $filters = AssignmentFilters::handedTo($this->actorId)->about($record, $loan->holder_revision);

        if ($this->agents->findAssignments($filters)->isNotEmpty()) {
            continue;
        }

        $instruction = LoanGoal::of($loan)->instruction();

        yield WakeLine::about($record, $instruction);
    }
}
```

### What comes before a goal

To show somebody how long a goal has to wait, ask `GoalPositionReader` with your `GoalItem`s, at most 100 at once. You get
how much the agent does first, and what it is doing now, as far as the one asking may see it. See
`domain/Loans/src/Support/LoanPositionWriter.php`, which the tool `test_library_loans_position` uses.
