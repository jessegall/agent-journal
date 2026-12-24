<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Options\Option;
use App\Enums\Icon;
use Domain\Automation\Dto\AutomationExample;
use Domain\Automation\Enums\ExampleTab;
use Domain\Automation\Enums\ExampleTone;
use Domain\Automation\Enums\RepeatType;
use Domain\Automation\Enums\TriggerType;
use Illuminate\Support\Carbon;

/**
 * The examples of automations the journal comes with, in the order their cards stand in.
 */
final readonly class ExampleCatalogue
{
    /**
     * The keys of the actions the examples do.
     */
    private const string SEND_MESSAGE = 'chat.send_message';

    private const string START_SUBAGENT = 'delegation.start_child';

    private const string MAKE_TASK = 'tasks.create';

    private const string NOTIFY = 'notifications.create';

    /**
     * The command that runs the tests of a project.
     */
    private const string RUN_TESTS = 'npm test';

    private const int MONDAY = 1;

    private const int FRIDAY = 5;

    public function __construct(private ActionRegistry $actions, private TriggerRegistry $triggers) {}

    /**
     * The examples whose event and action an installed domain supplies.
     *
     * @return list<AutomationExample>
     */
    public function all(): array
    {
        return array_values(array_filter(self::shipped(), $this->isAvailable(...)));
    }

    /**
     * The example with the key.
     *
     * @param  string  $key
     * @return Option<AutomationExample>
     */
    public function find(string $key): Option
    {
        $example = array_find($this->all(), static fn (AutomationExample $example): bool => $example->key === $key);

        return Option::fromValue($example);
    }

    /**
     * Every example the journal comes with.
     *
     * @return list<AutomationExample>
     */
    private static function shipped(): array
    {
        return [
            self::newErrors(),
            self::failingTests(),
            self::morningPlan(),
            self::finishedTasks(),
            self::releaseNotes(),
            self::blockedAgent(),
            self::oldPackages(),
            self::siteDown(),
            self::keptDecisions(),
            self::oldBranches(),
        ];
    }

    /**
     * Whether what it waits for and what it does are both installed.
     */
    private function isAvailable(AutomationExample $example): bool
    {
        if ($this->actions->available($example->actionKey)->isEmpty()) {
            return false;
        }

        if (! $example->triggerType()->is(TriggerType::Event)) {
            return true;
        }

        return $this->triggers->find($example->trigger['key'])->isDefined();
    }

    /**
     * A task for each new error.
     */
    private static function newErrors(): AutomationExample
    {
        return AutomationExample::from([
            'key' => 'errors',
            'icon' => Icon::Activity,
            'tone' => ExampleTone::Red,
            'tabs' => [ExampleTab::Tasks],
            'trigger' => self::dailyAt('09:00', RepeatType::Weekdays),
            'actionKey' => self::SEND_MESSAGE,
            'texts' => ['text'],
            'services' => ['Sentry', 'GitHub'],
        ]);
    }

    /**
     * The tests, repaired once they fail.
     */
    private static function failingTests(): AutomationExample
    {
        return AutomationExample::from([
            'key' => 'tests',
            'icon' => Icon::Terminal,
            'tone' => ExampleTone::Orange,
            'tabs' => [ExampleTab::Code],
            'trigger' => self::check(self::RUN_TESTS, 30, __('automation.example.tests.explanation')),
            'actionKey' => self::SEND_MESSAGE,
            'texts' => ['text'],
        ]);
    }

    /**
     * What is open, every morning.
     */
    private static function morningPlan(): AutomationExample
    {
        return AutomationExample::from([
            'key' => 'plan',
            'icon' => Icon::Sun,
            'tone' => ExampleTone::Yellow,
            'tabs' => [ExampleTab::Reports],
            'trigger' => self::dailyAt('08:30', RepeatType::Weekdays),
            'actionKey' => self::SEND_MESSAGE,
            'texts' => ['text'],
        ]);
    }

    /**
     * A second look at each task that is done.
     */
    private static function finishedTasks(): AutomationExample
    {
        return AutomationExample::from([
            'key' => 'review',
            'icon' => Icon::Agents,
            'tone' => ExampleTone::Blue,
            'tabs' => [ExampleTab::Code, ExampleTab::Tasks],
            'trigger' => self::event('tasks.completed'),
            'actionKey' => self::START_SUBAGENT,
            'texts' => ['profile', 'role', 'work'],
        ]);
    }

    /**
     * What changed, at the end of the week.
     */
    private static function releaseNotes(): AutomationExample
    {
        return AutomationExample::from([
            'key' => 'notes',
            'icon' => Icon::Documents,
            'tone' => ExampleTone::Cyan,
            'tabs' => [ExampleTab::Reports],
            'trigger' => self::weeklyOn(self::FRIDAY, '16:00'),
            'actionKey' => self::SEND_MESSAGE,
            'texts' => ['text'],
        ]);
    }

    /**
     * A notice once an agent says it is blocked.
     */
    private static function blockedAgent(): AutomationExample
    {
        return AutomationExample::from([
            'key' => 'blocked',
            'icon' => Icon::Bell,
            'tone' => ExampleTone::Orange,
            'tabs' => [ExampleTab::Alerts],
            'trigger' => self::said(__('automation.example.blocked.phrase')),
            'actionKey' => self::NOTIFY,
            'texts' => ['text'],
        ]);
    }

    /**
     * A task each month to update the packages.
     */
    private static function oldPackages(): AutomationExample
    {
        return AutomationExample::from([
            'key' => 'packages',
            'icon' => Icon::Layers,
            'tone' => ExampleTone::Violet,
            'tabs' => [ExampleTab::Code, ExampleTab::Tasks],
            'trigger' => self::monthlyAt('09:00'),
            'actionKey' => self::MAKE_TASK,
            'texts' => ['title', 'brief'],
        ]);
    }

    /**
     * A notice once a site does not answer.
     */
    private static function siteDown(): AutomationExample
    {
        return AutomationExample::from([
            'key' => 'site',
            'icon' => Icon::Power,
            'tone' => ExampleTone::Red,
            'tabs' => [ExampleTab::Alerts],
            'trigger' => self::check('curl -fsS https://site.example', 5, __('automation.example.site.explanation')),
            'actionKey' => self::NOTIFY,
            'texts' => ['text'],
        ]);
    }

    /**
     * Each answer, kept in a document.
     */
    private static function keptDecisions(): AutomationExample
    {
        return AutomationExample::from([
            'key' => 'decisions',
            'icon' => Icon::Book,
            'tone' => ExampleTone::Teal,
            'tabs' => [ExampleTab::Reports],
            'trigger' => self::event('questions.answered'),
            'actionKey' => self::SEND_MESSAGE,
            'texts' => ['text'],
        ]);
    }

    /**
     * The merged branches, removed every week.
     */
    private static function oldBranches(): AutomationExample
    {
        return AutomationExample::from([
            'key' => 'branches',
            'icon' => Icon::Branch,
            'tone' => ExampleTone::Green,
            'tabs' => [ExampleTab::Code],
            'trigger' => self::weeklyOn(self::MONDAY, '07:00'),
            'actionKey' => self::START_SUBAGENT,
            'texts' => ['profile', 'role', 'work'],
        ]);
    }

    /**
     * At the time, on the days it repeats on.
     *
     * @param  string  $time
     * @param  RepeatType  $repeat
     * @return array<string, mixed>
     */
    private static function dailyAt(string $time, RepeatType $repeat): array
    {
        return self::repeatedFrom(Carbon::now(), $time, ['type' => $repeat->value]);
    }

    /**
     * At the time, on one day of each week.
     *
     * @param  int  $day
     * @param  string  $time
     * @return array<string, mixed>
     */
    private static function weeklyOn(int $day, string $time): array
    {
        $repeat = [
            'type' => RepeatType::ChosenDays->value,
            'days' => [$day],
        ];

        return self::repeatedFrom(Carbon::now(), $time, $repeat);
    }

    /**
     * At the time, on the first day of each month.
     *
     * @param  string  $time
     * @return array<string, mixed>
     */
    private static function monthlyAt(string $time): array
    {
        $first = Carbon::now()->startOfMonth()->addMonth();

        return self::repeatedFrom($first, $time, ['type' => RepeatType::EveryMonth->value]);
    }

    /**
     * At the time from that day on, as often as it repeats. The time zone is that of who starts it.
     *
     * @param  Carbon  $day
     * @param  string  $time
     * @param  array<string, mixed>  $repeat
     * @return array<string, mixed>
     */
    private static function repeatedFrom(Carbon $day, string $time, array $repeat): array
    {
        return [
            'type' => TriggerType::Time->value,
            'localTime' => "{$day->toDateString()}T{$time}",
            'repeat' => $repeat,
        ];
    }

    /**
     * Once the event happens.
     *
     * @param  string  $key
     * @return array<string, mixed>
     */
    private static function event(string $key): array
    {
        return [
            'type' => TriggerType::Event->value,
            'key' => $key,
        ];
    }

    /**
     * Once somebody writes the phrase in the chat.
     *
     * @param  string  $phrase
     * @return array<string, mixed>
     */
    private static function said(string $phrase): array
    {
        return [
            'type' => TriggerType::Said->value,
            'phrase' => $phrase,
        ];
    }

    /**
     * Once the command fails, tried every so many minutes.
     *
     * @param  string  $command
     * @param  int  $minutes
     * @param  string  $explanation
     * @return array<string, mixed>
     */
    private static function check(string $command, int $minutes, string $explanation): array
    {
        return [
            'type' => TriggerType::Check->value,
            'command' => $command,
            'everyMinutes' => $minutes,
            'explanation' => $explanation,
        ];
    }
}
