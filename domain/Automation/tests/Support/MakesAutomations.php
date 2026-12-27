<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\RecordReference;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Data\ChosenActionData;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Data\RepeatData;
use Domain\Automation\Data\TimeTriggerData;
use Domain\Automation\Data\TriggerData;
use Domain\Automation\Enums\Limit;
use Domain\Automation\Models\Automation;
use Domain\Automation\Resources\AutomationResource;
use Domain\Automation\Support\AgentUsers;
use Domain\Automation\Support\ApprovalAccess;
use Domain\Automation\Support\DraftAccess;
use Domain\Automation\Support\EditorAccess;
use Domain\Automation\Support\HomeAccess;
use Domain\Automation\Support\ReachAccess;
use Domain\Automation\Support\WorkAccess;
use Override;
use Tests\Fixtures\DockCards\Bookmark;
use Tests\Fixtures\DockCards\BookmarksDomain;
use Tests\Support\SeedsBookmarks;

/**
 * Makes automations at the desk of the acting user, on a clock that stands still at nine in the morning in Amsterdam.
 */
trait MakesAutomations
{
    use SeedsBookmarks;

    /**
     * What a request makes once to decide on access.
     */
    private const array KEPT_ACCESS = [
        AgentUsers::class,
        ApprovalAccess::class,
        DraftAccess::class,
        EditorAccess::class,
        HomeAccess::class,
        ReachAccess::class,
        WorkAccess::class,
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-02-01T09:00:00+01:00');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [...parent::extraDomains(), BookmarksDomain::class, DesksDomain::class];
    }

    /**
     * A new automation at the desk of the actor that writes the note, at the time given in Amsterdam, with its
     * repeat and its limit.
     */
    private function automationAt(
        string $localTime,
        string $text = 'What is missing?',
        RepeatData $repeat = new RepeatData(),
        Limit $limit = Limit::None,
    ): AutomationResource {
        return $this->automationOn(self::timeIn($localTime, $repeat), $text, $limit);
    }

    /**
     * A new automation at the desk of the actor that writes the note when the trigger says so.
     */
    private function automationOn(
        TriggerData $trigger,
        string $text = 'What is missing?',
        Limit $limit = Limit::None,
    ): AutomationResource {
        $data = CreateAutomationData::new(
            title: 'Release watch',
            place: $this->deskOf($this->current()->actor()),
            trigger: $trigger,
            action: self::action($text),
            limit: $limit,
        );

        return $this->dispatch(new CreateAutomationCommand($data));
    }

    /**
     * Starts the domains again, with what a request keeps of them.
     */
    private function startDomainsAgain(): void
    {
        $this->restartDomains();

        foreach (self::KEPT_ACCESS as $kept) {
            $this->app->forgetInstance($kept);
        }
    }

    /**
     * Switches off the domain of the desks, with the action it supplies.
     */
    private function withoutDesks(): void
    {
        $domains = array_diff(config('journal.domains'), [DesksDomain::class]);

        config(['journal.domains' => array_values($domains)]);

        $this->startDomainsAgain();
    }

    /**
     * Switches the domain of the desks on again.
     */
    private function withDesks(): void
    {
        config(['journal.domains' => [...config('journal.domains'), DesksDomain::class]]);

        $this->startDomainsAgain();
    }

    /**
     * The automation as it is stored now.
     */
    private function stored(string $automationId): Automation
    {
        return Automation::query()->findOrFail($automationId);
    }

    /**
     * The desk only the actor may write at.
     */
    private function deskOf(Actor $actor): string
    {
        return RecordReference::to(Bookmark::class, $actor->actorId())->toText();
    }

    /**
     * The desk everybody may work at, as the target of a check.
     */
    private function sharedDesk(): string
    {
        return RecordReference::to(Bookmark::class, DeskCheckRunner::SHARED_DESK)->toText();
    }

    /**
     * What the automations of a test do.
     */
    private static function action(string $text = 'What is missing?'): ChosenActionData
    {
        return ChosenActionData::from([
            'key' => 'desks.note',
            'input' => ['text' => $text],
        ]);
    }

    /**
     * The time on the clock of Amsterdam, and how it repeats.
     */
    private static function timeIn(string $localTime, RepeatData $repeat = new RepeatData()): TimeTriggerData
    {
        return TimeTriggerData::from([
            'localTime' => $localTime,
            'timezone' => 'Europe/Amsterdam',
            'repeat' => $repeat,
        ]);
    }

    /**
     * The moment as the database or the model keeps it.
     */
    private static function moment(CarbonInterface|string $kept): CarbonImmutable
    {
        return CarbonImmutable::parse($kept);
    }
}
