<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Illuminate\Contracts\Events\Dispatcher;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\EventGroupValidator;
use Tests\Fixtures\EventGroups\Contracts\LonelyGroup;
use Tests\Fixtures\EventGroups\Empty\Events\ItemHappened;
use Tests\Fixtures\EventGroups\ForeignBase\Events\ForeignRecordRecorded;
use Tests\Fixtures\EventGroups\Membership\Events\GroupMemberAdded;
use Tests\Fixtures\EventGroups\Membership\Events\MembershipEvent;
use Tests\Fixtures\EventGroups\Membership\Events\RecordAddedWithoutBase;
use Tests\Fixtures\EventGroups\Membership\Events\WrongBaseAttached;
use Tests\Fixtures\EventGroups\Membership\Listeners\RecordEvent;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every event extends the one base event of its domain, or of its subject in Core, and smaller groups are interfaces
 * events join, so a listener typed on a base or a group receives every event of it and no list of events is kept.
 */
#[TimeLimit(seconds: 20, reason: 'It reads every event and contract folder of the project.')]
final class EventGroupTest extends TestCase
{
    public function test_the_events_of_the_project_form_their_groups(): void
    {
        $faults = ArchitectureTester::findingsOf(EventGroupValidator::class);

        $this->assertNoResults($faults, ArchitectureTester::messageOf(EventGroupValidator::class));
        $this->assertNoResults(EventGroupValidator::wiringFaults(self::wiring()));
    }

    public function test_each_fault_of_a_group_is_pointed_out(): void
    {
        $root = base_path('tests/Fixtures/EventGroups');
        $folders = ["{$root}/Membership/Events", "{$root}/ForeignBase/Events", "{$root}/Empty/Events"];
        $groups = new EventGroupValidator($folders, $folders);
        $facts = ArchitectureTester::findingsByFile($groups, [$root]);
        $events = $groups->eventsIn($facts);
        $contracts = $groups->groupsIn($facts);

        $actual = self::named($groups->baseFaults($events), $events);
        $expected = [RecordAddedWithoutBase::class, WrongBaseAttached::class, ItemHappened::class];
        sort($actual);
        sort($expected);
        $this->assertSame($expected, $actual);
        $this->assertCount(2, $groups->domainBaseFaults($facts));
        $this->assertSame([LonelyGroup::class], self::named($groups->emptyGroupFaults($events, $contracts), [LonelyGroup::class]));
        $this->assertSame([GroupMemberAdded::class], self::named($groups->stemFaults($events, $contracts), [GroupMemberAdded::class]));
        $this->assertSame([MembershipEvent::class.':'], self::locationsOf($groups->sharedPropertyFaults($events, $contracts)));
        $named = self::named(EventGroupValidator::wiringFaults([ForeignRecordRecorded::class => [RecordEvent::class.'@handle']]), [ForeignRecordRecorded::class]);
        $this->assertSame(
            [ForeignRecordRecorded::class],
            $named,
        );
    }

    /**
     * The classes among those given that a fault names, in the order given.
     *
     * @param  list<string>  $faults
     * @param  list<string>  $classes
     * @return list<string>
     */
    private static function named(array $faults, array $classes): array
    {
        return array_values(array_filter(
            $classes,
            fn (string $class) => array_any($faults, fn (string $fault) => preg_match(self::wholeName($class), $fault) === 1),
        ));
    }

    /**
     * A pattern that finds the class name as a whole name, not as the start of a longer one.
     */
    private static function wholeName(string $class): string
    {
        return '/'.preg_quote($class, '/').'(?![\\w\\\\])/';
    }

    /**
     * Each event with the listeners the app wires to it, written as Class@method, of the listener classes only.
     *
     * @return array<string, list<string>>
     */
    private static function wiring(): array
    {
        $wiring = [];

        foreach (app(Dispatcher::class)->getRawListeners() as $event => $listeners) {
            preg_match_all('/([A-Za-z\\\\]+\\\\Listeners\\\\\w+)@(\w+)/', stripslashes((string) json_encode($listeners)), $found);
            $wiring[$event] = array_values(array_unique($found[0]));
        }

        return array_filter($wiring);
    }
}
