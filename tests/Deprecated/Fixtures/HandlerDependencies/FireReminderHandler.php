<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDependencies;

use App\Deprecated\Bus\Contracts\CommandHandler;

/**
 * A handler that uses a dependency of every kind the rule refuses (reads, writes, dispatches, keeps state, takes a
 * model, through another class or an interface) and the kinds it allows (a validator, a calculator, a formatter and
 * the outside, each handed the reminder's resource).
 */
final readonly class FireReminderHandler implements CommandHandler
{
    public function __construct(
        private ReminderValidator $validator,
        private SnoozeCalculator $snoozes,
        private CalendarService $calendar,
        private ReminderFormatter $formatter,
        private ReminderLabeler $labeler,
        private ReminderQuery $query,
        private ReminderFinder $finder,
        private ReminderSummary $summary,
        private ReminderHistory $history,
        private ReminderArchiver $archiver,
        private ReminderNotifier $notifier,
        private ReminderCounter $counter,
        private ReminderStore $store,
    ) {}

    public function handle(Reminder $reminder): void
    {
        $resource = $reminder->resource();

        if (! $this->validator->isDue($resource)) {
            return;
        }

        $dueAt = $this->snoozes->nextDueAt($resource);
        $reminder->snoozeUntil($dueAt);
        $this->calendar->moveEvent($this->formatter->lineOf($resource), $dueAt);
        $this->record($reminder);
    }

    /**
     * The handler's own steps reach the dependencies too.
     */
    private function record(Reminder $reminder): void
    {
        $this->calendar->moveEvent($this->labeler->labelOf($reminder), $this->query->newestDueAt());
        $this->calendar->moveEvent($this->finder->dueAtOf((string) $reminder->getKey()), $this->store->newestDueAt());
        $this->calendar->moveEvent($this->summary->lineOf($reminder), '');
        $this->history->lastSnoozeOf($reminder);
        $this->archiver->archive($reminder);
        $this->notifier->notify($reminder);
        $this->counter->countFired();
    }
}
