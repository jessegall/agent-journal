# What a command handler may use

A class a command handler uses is idempotent: given the same input it always gives the same output, and nothing else
it does changes what the command reads, decides or writes. Its only other effect may be on the outside: an HTTP request,
a file, Docker or a program. Whether a class is so is judged by walking its whole call graph, through every class it
uses. The handler alone reads the records its action needs, through its resolvers, and makes every change.

- **Deterministic**: given the same input it gives the same output. It works out anything from the values and models
  the handler hands it, a yes or no included, and the handler may branch on its answer. It reads no records (no query
  and no model resolver), keeps no state and changes no records. A checker, a calculator, a formatter or a parser is
  such a class.
- **On the outside**: it acts on the world with what the handler gives it. It sends an HTTP request, writes or reads a
  file, runs a Docker command or talks to a program, and hands back what the outside answered.
- A handler never uses a class that reads records for it. Such a read is the handler's own, through a resolver of its
  constructor, or a question the model answers from its own columns and relations.
- Logic two handlers share lives in their base class or in a trait they both use, never in a class of its own that
  reads or writes records.
- When moving work out of a handler makes it cleaner, the class it moves to takes only what the handler hands it and
  reads nothing on its own.
- Who may act is decided by the command's policy, through `#[Authorize]`; a policy is not a class the handler uses.

## Example

Wrong: the handler asks a lookup that reads the records itself, so the answer rests on rows the handler did not lock
or hand it.

```php
final readonly class FireReminderHandler implements CommandHandler
{
    public function __construct(
        #[Bind, Lock]
        private ReminderResolver $reminder,
        private ReminderLookup $lookup,
    ) {}

    public function handle(FireReminderCommand $command): Reminder
    {
        $reminder = $this->reminder->resolve();

        if ($this->lookup->hasEarlierDueReminder($reminder->owner_id)) {
            return $reminder;
        }

        $reminder->fire();

        return $reminder;
    }
}

final readonly class ReminderLookup
{
    public function hasEarlierDueReminder(string $ownerId): bool
    {
        return Reminder::query()->ownedBy($ownerId)->dueBefore(CarbonImmutable::now())->exists();
    }
}
```

Right: the handler reads what it needs and hands it on. The checker and the calculator only work from what they are
handed, and the service acts on the outside with the time the handler gives it.

```php
final readonly class FireReminderHandler implements CommandHandler
{
    public function __construct(
        #[Bind, Lock, Load('owner.dueReminders')]
        private ReminderResolver $reminder,
        private ReminderChecker $checker,
        private SnoozeCalculator $snoozes,
        private CalendarService $calendar,
    ) {}

    public function handle(FireReminderCommand $command): Reminder
    {
        $reminder = $this->reminder->resolve();

        if (! $this->checker->isDue($reminder, $reminder->owner->dueReminders)) {
            return $reminder;
        }

        $dueAt = $this->snoozes->nextDueAt($reminder);
        $reminder->fireAndSnoozeUntil($dueAt);
        $this->calendar->moveEvent($reminder->calendar_event_id, $dueAt);

        return $reminder;
    }
}

final readonly class ReminderChecker
{
    /**
     * @param  Collection<int, Reminder>  $dueReminders
     */
    public function isDue(Reminder $reminder, Collection $dueReminders): bool
    {
        return ! $reminder->isFired() && $dueReminders->first()?->is($reminder) === true;
    }
}

final readonly class SnoozeCalculator
{
    public function nextDueAt(Reminder $reminder): CarbonImmutable
    {
        $minutes = min($reminder->snooze_minutes * 2, Reminder::LONGEST_SNOOZE_MINUTES);

        return $reminder->due_at->addMinutes($minutes);
    }
}

final readonly class CalendarService
{
    public function __construct(private Factory $http) {}

    public function moveEvent(string $eventId, CarbonImmutable $startsAt): void
    {
        $url = "https://calendar.example.com/events/{$eventId}";

        $this->http->patch($url, ['starts_at' => $startsAt->toIso8601String()])->throw();
    }
}
```

`tests/Architecture/HandlerDependenciesTest.php` walks the graph of every class a handler uses, injected or called
statically, and fails on one that starts a model query or names a model resolver, itself or through any class it uses. Models, resolvers, commands, value classes, enums, exceptions,
policies and framework classes are left out. A model change outside a handler is refused by `ModelChangeCallersTest`.
