<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Data\HealthFactData;
use App\Engine\Health\Dto\MeasureState;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Events\HealthAlertShown;
use App\Engine\Health\HealthStateReader;
use App\Engine\Health\Models\HealthAlert;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Core\Agents\Support\JournalDeveloperReader;

/**
 * Lets the agents that work on the code of the journal know of an alert on its health, once for each alert, as what
 * they run may be what it comes from. Only those in a chat with a user get it, as they can say what it means.
 */
final readonly class NoticeHealthAlert
{
    public function __construct(
        private HealthStateReader $states,
        private JournalDeveloperReader $developers,
        private CommandBus $commands,
    ) {}

    /**
     * Hands the alert to each of them; one that is part of the alert of another measure goes with that one.
     */
    public function handle(HealthAlertShown $shown): void
    {
        foreach ($this->states->read() as $state) {
            $alert = $state->leadingAlert()
                ->filter(static fn (HealthAlert $leading): bool => $leading->id === $shown->alertId)
                ->filterNot(static fn (HealthAlert $leading): bool => $leading->isIgnored());

            foreach ($alert as $found) {
                $this->notify(RecordReference::of($found), self::promptOf($state));
            }
        }
    }

    /**
     * Hands the line to every agent at work on the code of the journal that is in a chat with a user.
     */
    private function notify(RecordReference $alert, string $line): void
    {
        foreach ($this->developers->atWork() as $agent) {
            $data = HoldAgentNoticeData::ofNotice(new RecordNotice($agent->actorId(), $alert, $line));

            $this->commands->dispatch(new StartWithNoticeCommand($agent->actorId(), $data));
        }
    }

    /**
     * What is wrong, how much, and what it likely comes from.
     */
    private static function promptOf(MeasureState $state): string
    {
        $point = $state->point;
        $unit = $state->unit();

        $line = __('agents.prompts.health_alert', [
            'title' => $state->measure()->alertTitle(),
            'value' => $unit->write($point->value),
            'limit' => $unit->write($point->limit),
        ]);

        $cause = $state->cause()->map(self::causePromptOf(...));

        return implode(' ', [$line, ...$cause, self::actPromptOf($state->measure())]);
    }

    /**
     * What an agent does about it. A journal is only for whoever started it to stop, as somebody may work in it.
     */
    private static function actPromptOf(HealthMeasure $measure): string
    {
        if ($measure->is(HealthMeasure::SecondJournal)) {
            return __('agents.prompts.health_alert.act_journal');
        }

        return __('agents.prompts.health_alert.act');
    }

    /**
     * What it likely comes from, with what is known of that.
     */
    private static function causePromptOf(HealthCauseData $cause): string
    {
        $facts = array_map(self::factOf(...), $cause->facts);

        return __('agents.prompts.health_alert.cause', [
            'cause' => $cause->name,
            'value' => $cause->value,
            'facts' => implode(', ', $facts),
        ]);
    }

    /**
     * The fact with its label.
     */
    private static function factOf(HealthFactData $fact): string
    {
        return "{$fact->label}: {$fact->value}";
    }
}
