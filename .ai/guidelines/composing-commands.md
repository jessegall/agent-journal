# One action is one command, and its handler reads as the whole action

A command is one thing a user or an agent does: start an agent, end a session, remove a project. Its handler is the one
place that says, from top to bottom, what that action consists of.

## The idea

- One action is one command with one handler. A reader opens that handler and sees every step of the action in order.
- A handler may run other commands as steps of its own action. It does so by yielding them: `yield new XCommand(...)`.
  A command run this way is called a child here, and the handler that yields it its parent.
- A parent and its children run in one database transaction. When any step fails, everything the action did is undone.
- Use what exists. When a command already does a step, yield that command. Write a new command only for a step that
  nothing does yet.
- Keep an action in one place. Do not spread its steps over listeners, queued jobs, services and states, where a reader
  has to search for them. A listener or a state is for something that happens later, in answer to a fact, such as
  stopping a container after a session was asked to leave. It is not for the next step of the same action.
- Build the plain version first. Leave out permissions, limits and switches until someone asks for them. Each can be
  added later as one more step or one more check.
- When a command replaces code that was spread out, delete that code in the same change, with everything that existed
  only to serve it.

## The handler to copy

`App\Sessions\Commands\EndAgentSession\EndAgentSessionHandler` ends a session. Write handlers the way it is written,
and read it before you write or change one.

<!-- code: app/Sessions/Commands/EndAgentSession/EndAgentSessionHandler.php -->
```php
/**
 * Ends a session whose driver has stopped: its live turn exits, its projects are released, its states close and its
 * token is revoked; the session a switch waited for then opens.
 */

#[Atomic]
final readonly class EndAgentSessionHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('agent')]
        private AgentSessionResolver $session,

    ) {}

    /**
     * @return Generator<int, ReleaseSessionProjectsCommand|CloseSessionStackCommand|OpenSessionCommand, mixed, void>
     */
    public function handle(EndAgentSessionCommand $command): Generator
    {
        $session = $this->session->resolve();

        if (! $session->isDeparting()) {
            return;
        }

        $successor = $this->successorOptions($session);

        $this->stopWaitingWork($session);

        $sessionId = $session->id;

        yield new ReleaseSessionProjectsCommand($sessionId);
        yield new CloseSessionStackCommand($sessionId);

        $this->end($session);

        if ($successor->isDefined()) {
            yield new OpenSessionCommand($session->agent_id, $successor->get());
        }
    }

    /**
     * Drops the switch that waited for the session and exits its live turn.
     */
    private function stopWaitingWork(AgentSession $session): void
    {
        if ($session->switch !== null) {
            $session->deleteSessionSwitch();
        }

        $session->liveTurn?->exit();
    }

    /**
     * Marks the session ended now and revokes its token.
     */
    private function end(AgentSession $session): void
    {
        $session->endAt(CarbonImmutable::now());
        $session->sessionToken?->revokeAt(CarbonImmutable::now());
    }

    /**
     * What the session that follows runs on: what the waiting switch asked for, none when no switch waited or the
     * agent is retired.
     *
     * @return Option<SessionOptions>
     */
    private function successorOptions(AgentSession $session): Option
    {
        if ($session->agent->isRetired()) {
            return None::create();
        }

        return Option::fromValue($session->switch?->options);
    }
}
```

What makes it a good handler:

- **It is handed one thing.** Its constructor takes the session its command names, read through a resolver:
  `#[Bind, Lock, Load('agent')] private AgentSessionResolver $session`. `Bind` reads the session by the command's
  `sessionId`, `Lock` locks its row for the change, and `Load` reads its agent in the same go. It takes no service and
  no repository, and no second resolver for something that belongs to the session.
- **`handle` is the action, in order.** It reads the session, returns early when there is nothing to do, reads what it
  will need later before changing anything, changes the session's own rows, and then yields the steps that other
  commands do. It has at most eight statements; a line that yields a command is not counted.
- **What belongs to the session is reached through the session.** Its agent is `$session->agent`. A row that exists
  only under a condition has a relationship with a name of its own: `$session->liveTurn` is the turn that is running,
  `$session->switch` is the change of driver that waits for the session to stop. The handler passes the session to its
  private methods, never the agent or the switch beside it.
- **Something that may be missing is written plainly.** A row that may not exist and needs one call takes `?->`:
  `$session->switch?->delete()`. A value that may not exist and is handed on is an option, made with
  `Option::fromValue(...)`. An option holds one value or none: ask it `isDefined()` and read it with `get()`. Do not
  loop over an option; a loop reads as if there were a list.
- **A private method does one small thing and is named for it.** `end` marks the session ended and revokes its token.
  `successorOptions` answers what the next session runs on. A method that answers a question changes nothing, and a
  private method never yields a command.
- **Values that always travel together are one value.** The driver, account, model and effort of a session are a
  `SessionOptions`. The record that holds them hands them out (`$switch->options()`), so no call lists the four.
- **Read a path once per method.** Bind `$command->source` to `$source` when the method needs it twice. Do the same
  for `$command->actor()` and for paths on a record the method holds.
- **Name the result of a constructor before reading it.** Write `$entry = DockEntry::create(...);` before
  `return $entry->getKey();`. The same rule applies when an argument needs a field of the new record.
- **Put the default on the model's constructor.** Declare the usual value as the last optional parameter. A caller
  uses that value by omitting the argument and passes a value only when it needs to override the default.
- **A step is a command of its own only when that helps.** A step that only this action runs, and that reads as part
  of it, stays in this handler. It becomes a child command when a second action needs it, or when it belongs to
  another part of the code: releasing the session's projects is a command of Projects, closing its stack a command of
  the session's states.

## A handler that reads through a scope

`App\Projects\Commands\ReleaseSessionProjects\ReleaseSessionProjectsHandler` lets go of the projects a session
worked in. Its command names only the session, and the records it needs are that session's projects and turns.

<!-- code: app/Projects/Commands/ReleaseSessionProjects/ReleaseSessionProjectsHandler.php -->
```php
/**
 * Takes each project's state off a session that took its projects.
 */
final readonly class ReleaseSessionProjectsHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Load('projects')]
        private AgentSessionResolver $session,

    ) {}

    public function handle(ReleaseSessionProjectsCommand $command): void
    {
        $session = $this->session->resolve();

        // A session that never had a turn admitted never took its projects.
        if (! $session->hasTakenTurns()) {
            return;
        }

        foreach ($session->projects as $record) {
            $record->release();
        }
    }
}
```

- The `#[Scoped(...)]` line above the class limits what this class reads to the command's session. `SessionRecord` is
  an interface that every model belonging to a session implements, so the one line covers both resolvers.
  `new SessionScope()` takes the session from the command's `sessionId`, the name that scope reads when it is given
  none.
- Neither property has a `#[Bind]`, because the command carries no id for them: they are found through the scope.
  `#[Many]` says each reads every matching record.
- `$this->turns->exists()` asks the database whether the session has a turn, without reading any.
- `$this->projects->resolve()` reads the session's projects, and the handler tells each one what happened.

## Who acts

- A handler reads who acts from its command: `$command->actor()`. The bus fixes the actor on the command when the
  action starts, and it travels with it into child commands and queued work.
- A handler never asks the current-actor service or the request who is signed in: in a queued or delayed step that
  can be nobody, or someone else.

## One action is one command, whatever its scenarios

- Two commands that end in the same change of the same record, under the same policy and access, are one command,
  even when they are reached from different places, by different callers or with different inputs. Merge them and
  keep the name that says what the action is.
- A command that needs another policy or another access is another action, even when it ends in the same change:
  closing your own draft (`CloseDocument`, Edit) and recovering someone else's abandoned draft with a reason
  (`RecoverDocument`, AdministerDocuments) stay two commands. Never merge them by making the policy decide on the
  input.
- The one command handles each scenario itself: a user, an agent or the journal calling it; one record or a group; a
  record that exists or one it makes. `OpenInbox` finds the inbox of a set of members or makes it, for every caller.
- Before you write a command, search for one that already ends in the same change. Write a new command only for an
  action no command performs.
- A merged command replaces the commands it merges in the same change: their classes, routes, tools, tests and
  receipts go with them.

## Each model change has one command

- A model change is a public model method that writes its own rows: a named constructor, a transition or a delete.
  Exactly one command makes each change. No other handler reaches it, directly or through anything it calls: a
  model method, a parent's relation API, a support class or a service.
- A handler that needs a change another command makes yields that command.
- When you write a handler whose change another handler already makes, but that handler also does work you do not
  want, move the change into a command of its own and let both handlers yield it. `ReviseSettings` is the example:
  `SetSetting` and `SwitchSettingGroup` each work out what to store, and both yield `ReviseSettings`, which locks
  the settings, checks the revision and stores the next one.
- Two commands that only make the same change, under the same policy, are one command: merge them.
- Two commands under different policies stay two actions, and both yield one child-only command that makes the
  change.
- A service or support class makes no change of its own; its write is a command its callers yield.
- `tests/Architecture/CommandStepsTest.php` walks every handler through all it calls and fails on a change two
  commands reach, and on a call named like a change whose receiver's class the code does not show.

## An action made of other actions is a composite command

- A composite command is an action of its own that only runs existing commands in order. `HandOverInbox` is the
  example: it yields `JoinInbox` for the new member, then `RemoveInboxMembers` for the old one.
- A composite has no model method, service, event or write of its own: only its yields, under `#[Atomic]`.
- When a controller, tool, listener, job or service runs two or more commands for one action, that sequence is a
  composite command it dispatches once.
- When a handler does by hand a step another command already does, it yields that command instead.

## Who may act is a policy

- Whether the caller may run a command is declared on the command with `#[Authorize(XPolicy::class, AccessType::...)]`
  and decided by that model's policy, before `handle` runs. `JoinInboxCommand` carries
  `#[Authorize(InboxPolicy::class, AccessType::Edit)]`.
- A handler never asks the caller's access, kind or ownership to decide whether it may go on: no access enum asked,
  no `isHeldBy` or owner check on `$command->actor()`, no refusal after asking about the caller. A scope only narrows
  which records a resolver reads; it never stands in for a permission.
- When callers of one command differ in what they may do, its policy says so. When the journal must run a command past a check a
  user meets, the parent yields it through a trusted child pair in `CoreCommandCatalogue::trustedChildren`, and the
  journal runs it as itself. Never write a second command for a second caller.
- No class answers permissions beside the policies: no `...Eligibility`, no checker service. An architecture test
  fails on a hand-written permission check outside a policy.

## Running a child

- A handler that yields returns a `Generator`. Say what it yields and what it returns in its doc comment:
  `@return Generator<int, ReleaseSessionProjectsCommand|OpenSessionCommand, mixed, void>`, with the handler's result
  in the last place.
- `yield new XCommand(...)` runs a child whose result the handler does not use.
- A handler, listener or state uses the trait `App\Bus\Concerns\InteractsWithBus` for what it yields beside its own
  commands and facts.
- `$id = yield from $this->childResult(new XCommand(...));` runs a child and gives its result, typed by that command.
  Write `return yield from $this->childResult(new XCommand(...));` to hand the result on.
- `$this->child(...)` gives the result as an option. Use it only for a child whose result may be missing.
- Yield a child only in `handle`, never in a private method. When a step in a private method needs a child, move that
  step into `handle`.
- Never inject another handler, and never run a command through the bus from inside a handler. The step is a yielded
  child.
- Mark a handler that yields with `#[Atomic]`: the handler and the commands it yields are one unit. When one of
  them fails, everything is rolled back.
- A child runs in its parent's transaction. A child marked `#[ReadsOneSnapshot]` needs its parent to have opened a
  snapshot; any other child runs either way.
- A fact, command or job that runs only once the change is saved is yielded with `$this->afterCommit(...)`:
  `yield $this->afterCommit(BundleActivated::forApproval($approval));`. A job that implements Laravel's
  `ShouldQueueAfterCommit` is yielded bare. `php tools/refactoring/interacts-with-bus.php --apply` rewrites the old
  forms.

## How it is laid out

- A yield has a blank line above and below it. Yields that follow each other stand together, with no blank line
  between them.
- A yielded command with more than three arguments has each argument on a line of its own.
- In `handle()`, keep consecutive statements of the same type together. Put one blank line between command reads,
  resolver reads, expressions whose result is discarded, and other assignments when the statement type changes.
  Control structures, returns, and yields keep their usual spacing.
- `composer lint` writes this layout.

## What a command holds and gives back

- Group promoted constructor parameters in this order: required ids, required value objects and enums, required plain
  values, then optional parameters. Keep the order within each group. Run
  `php tools/refactoring/command-parameters.php --write` to order the declarations and update affected calls.
- A command holds ids, small value classes and lists of them. It never holds a database model and never an array used
  as a map. Pass the id, and let the handler read and lock its own row.
- A command says what its handler gives back in its doc comment: `@extends SessionCommand<string>`. Run
  `php artisan commands:types` to write that line from the handler.
- Whoever runs a command gets an option: the handler's value, or none when the handler returns nothing. Read it with
  `->get()` when the command always has a value.
- A handler never returns `null`. When its value may be missing, it returns an option.
- A handler answers with the record it made or resolved, never with that record's id as a string:
  `return DockEntry::create(...);`. The bus hands the caller the record's identity (`RecordIdentity`, its type and
  id), so no model leaves the bus and a stored receipt stays a small value. `HandlerRecordResultTest` fails on a
  handler whose `handle()` answers with a string.
- A command that only other handlers yield is not open to users or agents: it has no `#[Authorize]` and no
  `#[CommandEntryAttribute]`, and its doc comment says which action runs it, such as "only the ending of a session
  runs it".

## Code shown in a guideline

- A guideline never holds a copy of a class written by hand. Put `<!-- code: app/Path/To/Class.php -->` on the line
  above a `php` code block, and `composer lint` fills the block with that file as it stands, without its imports.
- `composer lint:check` fails when a block differs from its file, so an example cannot fall behind the code.

## Tests

- Every command has a test file of its own under `tests/Commands`, a child command too.
- The test of a parent command proves the whole action, including what its children did.
