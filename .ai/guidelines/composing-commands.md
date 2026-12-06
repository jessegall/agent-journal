# One action, one command that reads as the whole story

- What a user or an agent does is one command. Its handler yields the small commands that each do one thing, in order, in one transaction, so the whole action reads top to bottom in one file and rolls back as a whole. `DispatchSubagentHandler` yields `StartAgentCommand`, `OpenInboxCommand` and `SendMessageCommand`, and that is all a dispatch is; `EndAgentSessionHandler` is the model for how a handler is written.
- Reuse what exists. A step that an existing command already does is that command, yielded; a new small command is written only for a step nothing does yet, and it stays small enough to be reused.
- Never scatter one action over listeners, jobs, services and states that a reader has to hunt down. A listener or a state is for something that reacts to a fact later, not for the next step of the same action.
- Build the bare bones first. Leave out permissions, grants, limits, reservations, reuse switches and other policy until they are asked for: each can be added later as one more yielded command or one more check, and building them in up front makes the design messy before it works. Giving an agent a project is mounting a folder into its container; anything more waits until it is needed.
- When a simpler composing command replaces a scattered path, the scattered path is removed in the same change, with everything that only existed to serve it.

## The model handler

`App\Sessions\Commands\EndAgentSession\EndAgentSessionHandler` is the handler to write like. Read it before you write or change one.

- It injects one thing: the record its command names, `#[Bind, Lock, Load('agent')] private AgentSessionResolver $session`. No service, no repository, no second resolver for what belongs to that record.
- `handle` reads top to bottom as the whole action, in at most eight statements: read the record, leave early when there is nothing to do, read what is needed later before it is changed, tell the record's own rows what happens (`$session->switch?->delete()`, `$session->liveTurn?->exit()`), then yield the steps other commands own.
- What belongs to the record is reached through it: a loaded relationship (`$session->agent`), a named relationship for one row under a condition (`$session->liveTurn`, `$session->switch`). The handler passes the record around, never a related record beside it.
- A row that may be missing and needs one call takes `?->`; a value that may be missing and is handed on is `Option::fromValue(...)`. An option holds one value or none, so it is asked `isDefined()` and read with `get()`; never loop over one, which reads like a list.
- A private method does one small piece of work of the handler and is named for it (`end`, `successorOptions`); one that reads never also changes. It never yields.
- Values that travel together are one value (`SessionOptions`), made by the record that holds them (`$switch->options()`), so no call lists them one by one.
- One action is one command. A step that only one action runs, and that reads as part of it, stays in that action's handler; it becomes a child command when a second action needs it or it stands for a subject of another part of the code (`ReleaseSessionProjectsCommand`, `CloseSessionStackCommand`).

The whole class, without its imports:

```php
/**
 * Ends a session whose driver has stopped: its live turn exits, its projects are released, its states close and its
 * token is revoked; the session a switch waited for then opens.
 */

#[AtomicChildren('Releasing the projects and opening the next session belong to the ending.')]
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
        $session->switch?->delete();
        $session->liveTurn?->exit();

        yield new ReleaseSessionProjectsCommand($session->id);
        yield new CloseSessionStackCommand($session->id);

        $this->end($session);

        if ($successor->isDefined()) {
            yield new OpenSessionCommand($session->agent_id, $successor->get());
        }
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

        return Option::fromValue($session->switch?->options());
    }
}
```

## How a composing handler is written

- The handler returns a `Generator`. `yield new XCommand(...)` runs a child whose result it does not need, inside the parent's transaction. A child whose result it uses runs through `Child::result`, which gives the result itself, typed by the child command: `$agentId = yield from Child::result(new StartAgentCommand($start));`, and `return yield from Child::result(new XCommand(...));` hands it on. `Child::run` gives the result as an `Option`, for the rare child whose result may be missing. Type the handler `@return Generator<int, Child|Other, mixed, Result>`.
- The bus gives every caller an `Option`: `Some` of a handler's value, `None` when the handler returns nothing, and an `Option` a handler returns itself passed on as it is. A caller reads it with `->get()` when the command always has a value, and handles the empty case otherwise. A handler never returns `null`: one whose value can be missing returns an `Option` of its command's result type. Each command declares its result in `@extends <Base>Command<TResult>`; `php artisan commands:types` writes it from the handler, and `CommandResultTypesTest` fails on a command without one or a result that holds `null`.
- A child is yielded only in `handle`, never in a private method of the handler: `handle` reads as the list of steps, and a private method only does work of its own. A step that needs a child is lifted into `handle`. A statement that yields a child directly is a step of the story and does not count toward a public method's statement limit; a `yield from` a method of the class does.
- A yield has a blank line above and below it; yields that follow each other stand together. A yielded command with more than three arguments has each argument on a line of its own. `php tools/refactoring/resolver-constructors.php --apply` writes it.
- Mark the handler `#[AtomicChildren('<why the children belong to this action>')]`, so its children commit or roll back with it.
- A child uses its parent's transaction. A child marked `#[ReadsOneSnapshot]` requires the parent to open a snapshot. A child with no snapshot requirement can run in either isolation.
- A command that only another action runs is child-only: it carries no `#[Authorize]` and no `#[Entry]`, and its doc comment says which action runs it ("only the move that numbered the output runs it"). `EndActorInboxParticipationCommand` and `ApproveProvenReaderCommand` are examples.
- A command carries ids, value classes and `list<...>` of them, never a map and never an Eloquent model: pass `ActorReference`, `RecordIdentity` or a Dto, and let the child load and lock its own row.
- A handler never injects another handler or calls one through the bus: the step is a yielded child. A service that ran several commands in a row becomes the handler that yields them.
- A fact that must wait for the commit defers itself: `yield new TaskRunClaimed(...)->afterCommit()`.
- Every new child command has its own test under `tests/Commands`, and the composing command's test proves the whole action, its children's effects included.
