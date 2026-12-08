# A command handler makes every decision

A decision is a yes or no a command handler acts on: whether a change happens, which branch it takes, whether it
refuses. A value worked out for the change, such as a time or a total, is no decision; what the handler does with it
is.

- Every decision is made inside the command handler: in a method of the handler, of its base class, or of a trait that
  handlers share. A question a model answers from its own columns and relations is a method of that model, and the
  handler asks it.
- A handler may use a class that acts on the outside with what the handler gives it: it sends an HTTP request, writes or
  reads a file, runs a Docker command or talks to a program. All it hands back is what the outside answered.
- A handler never uses a class that decides for it: no checker, guard, validator or eligibility class, and no service
  whose method answers yes or no, refuses, or hands back an answer the handler only branches on.
- A class that works out a value and hands it back, such as a calculator or a formatter, may help a handler: the
  handler decides what to do with the value. Such a class reads no records.
- Logic two handlers share lives in their base class or in a trait they both use, never in a class of its own.
- When moving work into a service makes the handler cleaner, the service keeps only the work on the outside and
  leaves every decision in the handler.
- Who may act is decided by the command's policy, through `#[Authorize]`; a policy is not a class the handler uses.

## Example

Wrong: the handler hands the reminder to a checker and does what its yes or no says.

```php
final readonly class FireReminderHandler implements CommandHandler
{
    public function __construct(
        #[Bind, Lock]
        private ReminderResolver $reminder,
        private ReminderChecker $checker,
    ) {}

    public function handle(FireReminderCommand $command): Reminder
    {
        $reminder = $this->reminder->resolve();

        if ($this->checker->isDue($reminder)) {
            $reminder->fire();
        }

        return $reminder;
    }
}

final readonly class ReminderChecker
{
    public function isDue(Reminder $reminder): bool
    {
        return ! $reminder->isFired() && $reminder->due_at <= CarbonImmutable::now();
    }
}
```

Right: the reminder answers about its own columns and the handler decides. A class that only works out a value, such
as a `SnoozeCalculator` that gives the next due time, may help, because the handler decides what to do with it; and a
service acts on the outside with what the handler gives it.

```php
final readonly class FireReminderHandler implements CommandHandler
{
    public function __construct(
        #[Bind, Lock]
        private ReminderResolver $reminder,
        private SnoozeCalculator $snoozes,
        private CalendarService $calendar,
    ) {}

    public function handle(FireReminderCommand $command): Reminder
    {
        $reminder = $this->reminder->resolve();

        if (! $reminder->isDue()) {
            return $reminder;
        }

        $dueAt = $this->snoozes->nextDueAt($reminder);
        $reminder->fireAndSnoozeUntil($dueAt);
        $this->calendar->moveEvent($reminder->calendar_event_id, $dueAt);

        return $reminder;
    }
}

final readonly class SnoozeCalculator
{
    public function nextDueAt(Reminder $reminder): CarbonImmutable
    {
        $minutes = min($reminder->snooze_minutes * 2, Reminder::LONGEST_SNOOZE_MINUTES);

        return CarbonImmutable::now()->addMinutes($minutes);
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

`tests/Architecture/HandlerDecisionsTest.php` follows each handler's calls on the classes it uses, injected or called
statically. It fails on a call that is handed a model, or a value read from one, and whose answer decides: the call
stands in a condition, is returned as a yes or no, or is a check that refuses (`assert`, `validate`, `check`, `ensure`,
`require`). Models, resolvers, commands, value classes, enums, exceptions, policies and framework classes are left out.
