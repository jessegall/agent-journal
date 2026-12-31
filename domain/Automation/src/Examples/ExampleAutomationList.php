<?php

declare(strict_types=1);

namespace Domain\Automation\Examples;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\PageActionData;
use App\Http\Examples\ExampleId;
use Carbon\CarbonImmutable;
use Domain\Automation\Actions\SendMessage;
use Domain\Automation\Commands\RunCheck\RunCheckCommand;
use Domain\Automation\Data\ChatAutomationTriggerData;
use Domain\Automation\Data\CheckDisplayData;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Data\RepeatData;
use Domain\Automation\Data\TimeTriggerData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\CheckStatus;
use Domain\Automation\Enums\RepeatType;
use Domain\Automation\Enums\RunCause;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Enums\TriggerType;
use Domain\Automation\Support\Timetable;

/**
 * The made-up automations of the web shop of a bakery.
 */
final readonly class ExampleAutomationList
{
    private const int FRIDAY = 5;

    private const int CHECK_MINUTES = 30;

    /**
     * The automations in the order of their numbers, the newest first.
     *
     * @return list<ExampleAutomation>
     */
    public function all(): array
    {
        return [
            self::morningPlan(),
            self::failingTests(),
            self::releaseNotes(),
            self::finishedWork(),
            self::packageUpdates(),
        ];
    }

    /**
     * The automation with the key; none for a key no automation has.
     *
     * @param  string  $key
     * @return Option<ExampleAutomation>
     */
    public function find(string $key): Option
    {
        return Option::fromValue(array_find(
            $this->all(),
            static fn (ExampleAutomation $automation): bool => $automation->key === $key,
        ));
    }

    /**
     * What is open, every working day.
     */
    private static function morningPlan(): ExampleAutomation
    {
        $time = self::timeAt('08:30', new RepeatData(RepeatType::Weekdays));
        $last = self::today('08:30')->subWeekday();
        $reason = __('automation.example_page.morning-plan.reason');

        return self::sending('morning-plan', 5, $time, [
            new ExampleRun($last, RunCause::Time),
            new ExampleRun($last->subWeekdays(1), RunCause::Time),
            new ExampleRun($last->subWeekdays(2), RunCause::Time, RunStatus::Failed, new Some($reason)),
            new ExampleRun($last->subWeekdays(3), RunCause::Time),
        ]);
    }

    /**
     * What changed, at the end of the week.
     */
    private static function releaseNotes(): ExampleAutomation
    {
        $time = self::timeAt('16:00', new RepeatData(RepeatType::ChosenDays, days: [self::FRIDAY]));
        $last = self::today('16:00')->previous(self::FRIDAY)->setTime(16, 0);

        return self::sending('release-notes', 3, $time, [
            new ExampleRun($last, RunCause::Time),
            new ExampleRun($last->subWeek(), RunCause::Time),
        ]);
    }

    /**
     * The tests, repaired once they fail.
     */
    private static function failingTests(): ExampleAutomation
    {
        $command = __('automation.example.tests.command');
        $interval = CheckTriggerData::intervalLabel(self::CHECK_MINUTES);
        $listed = __('automation.check.listed', ['interval' => $interval]);

        $trigger = new ChatAutomationTriggerData(
            TriggerType::Check,
            command: new Some($command),
            everyMinutes: self::CHECK_MINUTES,
            interval: new Some($interval),
            explanation: __('automation.example.tests.explanation'),
            shownCommand: $command,
            targetName: new Some(__('automation.example_page.place')),
        );

        $run = PageActionData::ofCommand(
            __('automation.check.run'),
            RunCheckCommand::class,
            ExampleId::of('failing-tests'),
        );

        $check = CheckDisplayData::from([
            'status' => CheckStatus::Passing,
            'at' => CarbonImmutable::now()->subMinutes(12)->toIso8601ZuluString(),
            'label' => CheckStatus::Passing->label(),
            'output' => '',
            'reason' => '',
            'run' => $run,
            'targetName' => __('automation.example_page.place'),
        ]);

        return new ExampleAutomation(
            key: 'failing-tests',
            number: 4,
            trigger: $trigger,
            listedWhen: $listed,
            shownWhen: $listed,
            icon: TriggerType::Check->icon(),
            actionKey: SendMessage::KEY,
            actionLabel: __('automation.chat.send_message.label'),
            doneLabel: __('automation.chat.send_message.done'),
            check: new Some($check),
            runs: [new ExampleRun(self::today('10:30')->subDays(6), RunCause::Check)],
        );
    }

    /**
     * A second look at each task that is done.
     */
    private static function finishedWork(): ExampleAutomation
    {
        $when = __('automation.example_page.finished-work.when');
        $yesterday = CarbonImmutable::now()->subDay();

        return new ExampleAutomation(
            key: 'finished-work',
            number: 2,
            trigger: new ChatAutomationTriggerData(TriggerType::Event, line: new Some($when)),
            listedWhen: $when,
            shownWhen: $when,
            icon: TriggerType::Event->icon(),
            actionKey: 'example.start_agent',
            actionLabel: __('automation.example_page.finished-work.action'),
            doneLabel: RunStatus::Succeeded->label(),
            runs: [
                new ExampleRun($yesterday, RunCause::Event),
                new ExampleRun($yesterday->subHours(5), RunCause::Event),
            ],
        );
    }

    /**
     * The packages of the shop, once a month, which somebody paused.
     */
    private static function packageUpdates(): ExampleAutomation
    {
        $time = self::timeAt('07:00', new RepeatData(RepeatType::EveryMonth));

        return new ExampleAutomation(
            key: 'package-updates',
            number: 1,
            trigger: ChatAutomationTriggerData::ofTime($time),
            listedWhen: $time->listLabel([]),
            shownWhen: $time->pageLabel([], []),
            icon: TriggerType::Time->icon(),
            actionKey: 'example.create_task',
            actionLabel: __('automation.example_page.package-updates.action'),
            doneLabel: RunStatus::Succeeded->label(),
            status: AutomationStatus::Off,
        );
    }

    /**
     * An automation that sends a message at a time.
     *
     * @param  string  $key
     * @param  int  $number
     * @param  TimeTriggerData  $time
     * @param  list<ExampleRun>  $runs
     * @return ExampleAutomation
     */
    private static function sending(string $key, int $number, TimeTriggerData $time, array $runs): ExampleAutomation
    {
        $nextAt = new Timetable($time)->firstAfter(CarbonImmutable::now())
            ->map(static fn (CarbonImmutable $next): string => $next->toIso8601ZuluString());

        return new ExampleAutomation(
            key: $key,
            number: $number,
            trigger: ChatAutomationTriggerData::ofTime($time),
            listedWhen: $time->listLabel([]),
            shownWhen: $time->pageLabel([], []),
            icon: TriggerType::Time->icon(),
            actionKey: SendMessage::KEY,
            actionLabel: __('automation.chat.send_message.label'),
            doneLabel: __('automation.chat.send_message.done'),
            nextAt: $nextAt,
            runs: $runs,
        );
    }

    /**
     * The time as somebody chose it a month ago, in the time zone of the journal.
     */
    private static function timeAt(string $time, RepeatData $repeat): TimeTriggerData
    {
        $day = CarbonImmutable::now()->startOfMonth()->subMonth()->toDateString();

        return new TimeTriggerData("{$day}T{$time}", date_default_timezone_get(), $repeat);
    }

    /**
     * That time today.
     */
    private static function today(string $time): CarbonImmutable
    {
        return CarbonImmutable::today()->setTimeFromTimeString($time);
    }
}
