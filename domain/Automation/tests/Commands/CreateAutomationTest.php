<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Data\ChosenActionData;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Data\RepeatData;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Data\TimeTriggerData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\RepeatType;
use Domain\Automation\Events\AutomationCreated;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Tests\Support\MakesAutomations;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateAutomationCommand::class)]
final class CreateAutomationTest extends EngineTestCase
{
    use MakesAutomations;

    public function test_a_trigger_of_a_wrong_type_is_refused_in_words(): void
    {
        foreach (['made up', ['type' => ['time']]] as $trigger) {
            try {
                CreateAutomationData::validateAndCreate(['title' => 'Release watch', 'trigger' => $trigger]);

                $this->fail('A trigger that cannot be read went through.');
            } catch (ValidationException $refused) {
                $this->assertSame(['trigger.type'], $refused->validator->errors()->keys());
            }
        }
    }

    public function test_a_new_automation_is_on_and_waits_for_its_time_on_the_clock_of_its_zone(): void
    {
        $actor = $this->actor();

        $this->recordEvents();

        $first = $this->automationAt('2027-02-01T10:30');
        $second = $this->automationAt('2027-07-01T10:30');

        $this->assertSame($actor->actorId(), $first->actorId);
        $this->assertSame('Release watch', $first->title);
        $this->assertSame($this->deskOf($actor), $first->place);
        $this->assertSame(AutomationStatus::On, $first->status);
        $this->assertSame(1, $first->version);
        $this->assertSame('desks.note', $first->action->key);
        $this->assertSame(['text' => 'What is missing?'], $first->action->input);
        $this->assertSame($actor->actorId(), $first->action->recipientId);
        $this->assertSame($first->number + 1, $second->number);

        $winter = self::moment($first->nextAt->get());
        $summer = self::moment($second->nextAt->get());

        $this->assertTrue($winter->equalTo('2027-02-01T09:30:00Z'));
        $this->assertTrue($summer->equalTo('2027-07-01T08:30:00Z'));

        $this->assertRaised(
            AutomationCreated::class,
            static fn (AutomationCreated $event): bool => $event->automationId === $first->id
                && $event->place === $first->place,
        );
    }

    public function test_a_repeat_whose_first_time_is_over_waits_for_the_next_one(): void
    {
        $this->actor();

        $automation = $this->automationAt('2027-01-04T08:00', repeat: RepeatData::from([
            'type' => RepeatType::EveryDay,
        ]));

        $this->assertSame(RepeatType::EveryDay, $automation->trigger->repeat->type);
        $this->assertTrue(self::moment($automation->nextAt->get())->equalTo('2027-02-02T08:00:00+01:00'));
    }

    /**
     * @param  array<string, mixed>  $repeat
     */
    #[DataProvider('repeatsWithoutATime')]
    public function test_a_repeat_without_a_time_ahead_is_refused(array $repeat): void
    {
        $this->actor();

        $repeatData = RepeatData::from($repeat);

        $this->assertThrows(
            fn () => $this->automationAt('2027-01-04T08:00', repeat: $repeatData),
            AutomationRefused::class,
        );

        $this->assertDatabaseCount('automations', 0);
    }

    /**
     * The repeats that never come again after the first of February.
     *
     * @return array<string, array{array<string, mixed>}>
     */
    public static function repeatsWithoutATime(): array
    {
        return [
            'its last day is over' => [[
                'type' => RepeatType::EveryDay,
                'until' => new Some('2027-01-31'),
            ]],
            'no day is chosen' => [['type' => RepeatType::ChosenDays]],
        ];
    }

    #[DataProvider('refusedTimes')]
    public function test_a_time_that_never_comes_is_refused(string $localTime, string $refusal): void
    {
        $this->actor();

        try {
            $this->automationAt($localTime);

            $this->fail('The time was taken.');
        } catch (AutomationRefused $refused) {
            $this->assertSame($refusal, $refused->refusal);
        }

        $this->assertDatabaseCount('automations', 0);
    }

    /**
     * The times no clock shows any more.
     *
     * @return array<string, array{string, string}>
     */
    public static function refusedTimes(): array
    {
        return [
            'over' => ['2027-02-01T08:59', 'automation.time_passed'],
            'skipped as summer time starts' => ['2027-03-28T02:30', 'automation.time_skipped'],
        ];
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    #[DataProvider('incompleteValues')]
    public function test_values_that_make_no_automation_are_refused(array $changes): void
    {
        $changed = array_map(value(?), $changes);

        $values = [
            'title' => 'Release watch',
            'place' => $this->deskOf($this->actor()),
            'trigger' => self::timeIn('2027-02-01T10:30'),
            'action' => self::action(),
            ...$changed,
        ];

        $this->assertThrows(
            static fn () => CreateAutomationData::new(...$values),
            ValidationException::class,
        );
    }

    public function test_one_without_a_name_gets_the_first_line_of_what_it_says(): void
    {
        $data = CreateAutomationData::new(
            title: '  ',
            place: $this->deskOf($this->actor()),
            trigger: self::timeIn('2027-02-01T10:30'),
            action: self::action("What is missing?\nLook in every folder."),
        );

        $this->assertSame('What is missing?', $this->dispatch(new CreateAutomationCommand($data))->title);
    }

    public function test_a_phrase_nobody_can_say_is_refused(): void
    {
        $this->actor();

        try {
            $this->automationOn(SaidTriggerData::word('?!'));

            $this->fail('The phrase was taken.');
        } catch (AutomationRefused $refused) {
            $this->assertSame('automation.nothing_to_say', $refused->refusal);
        }

        $this->assertDatabaseCount('automations', 0);
    }

    public function test_values_the_action_cannot_work_with_are_refused(): void
    {
        $this->actor();

        $this->assertThrows(fn () => $this->automationAt('2027-02-01T10:30', ''), ValidationException::class);
        $this->assertDatabaseCount('automations', 0);
    }

    public function test_an_action_no_domain_supplies_is_refused(): void
    {
        $values = CreateAutomationData::new(
            title: 'Release watch',
            place: $this->deskOf($this->actor()),
            trigger: self::timeIn('2027-02-01T10:30'),
            action: ChosenActionData::from(['key' => 'nowhere.nothing']),
        );

        $this->assertThrows(fn () => $this->dispatch(new CreateAutomationCommand($values)), AutomationRefused::class);
        $this->assertDatabaseCount('automations', 0);
    }

    /**
     * One wrong value each.
     *
     * @return array<string, array{array<string, mixed>}>
     */
    public static function incompleteValues(): array
    {
        return [
            'no record to stand in' => [['place' => 'nowhere']],
            'no time' => [['trigger' => static fn () => TimeTriggerData::from([
                'localTime' => 'tomorrow',
                'timezone' => 'Europe/Amsterdam',
            ])]],
            'no words' => [['trigger' => static fn () => SaidTriggerData::word('  ')]],
            'no time zone' => [['trigger' => static fn () => TimeTriggerData::from([
                'localTime' => '2027-02-01T10:30',
                'timezone' => 'Mars',
            ])]],
            'no day of the week' => [[
                'trigger' => static fn () => self::timeIn('2027-02-01T10:30', RepeatData::from([
                    'type' => RepeatType::ChosenDays,
                    'days' => [8],
                ])),
            ]],
            'no hours between' => [[
                'trigger' => static fn () => self::timeIn('2027-02-01T10:30', RepeatData::from([
                    'type' => RepeatType::Hours,
                    'hours' => 0,
                ])),
            ]],
            'too few minutes between' => [[
                'trigger' => static fn () => self::timeIn('2027-02-01T10:30', RepeatData::from([
                    'type' => RepeatType::Minutes,
                    'minutes' => 4,
                ])),
            ]],
            'too many minutes between' => [[
                'trigger' => static fn () => self::timeIn('2027-02-01T10:30', RepeatData::from([
                    'type' => RepeatType::Minutes,
                    'minutes' => 60,
                ])),
            ]],
            'no last day' => [[
                'trigger' => static fn () => self::timeIn(
                    '2027-02-01T10:30',
                    RepeatData::from([
                        'type' => RepeatType::EveryDay,
                        'until' => new Some('one day'),
                    ]),
                ),
            ]],
            'no action' => [['action' => static fn () => ChosenActionData::from(['key' => ''])]],
        ];
    }
}
