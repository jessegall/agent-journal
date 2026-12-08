<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDependencies;

use App\Bus\Contracts\CommandHandler;

/**
 * A handler that uses three classes the rule refuses (one that queries, one that reads through a resolver, one that
 * reads through another class) and three
 * it allows: a checker and a calculator that work only from what they are handed, and a service on the outside.
 */
final readonly class FireReminderHandler implements CommandHandler
{
    public function __construct(
        private ReminderChecker $checker,
        private SnoozeCalculator $snoozes,
        private CalendarService $calendar,
        private ReminderLookup $lookup,
        private ReminderFinder $finder,
        private ReminderSummary $summary,
    ) {}

    public function handle(Reminder $reminder): void
    {
        if (! $this->checker->isDue($reminder)) {
            return;
        }

        $dueAt = $this->snoozes->nextDueAt($reminder);
        $reminder->snoozeUntil($dueAt);
        $this->calendar->moveEvent($reminder, $dueAt);
        $this->calendar->moveEvent($reminder, $this->lookup->newestDueAt());
        $this->calendar->moveEvent($reminder, $this->finder->dueAtOf((string) $reminder->getKey()));
        $this->calendar->moveEvent($reminder, $this->summary->lineOf($reminder));
    }
}
