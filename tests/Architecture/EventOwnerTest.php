<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Support\CommandRegistry;
use Tests\Architecture\Support\CommandReach;
use Tests\Architecture\Support\EventOwnerScan;
use Tests\Architecture\Support\EventRole;
use Tests\Fixtures\EventProducers\Events\FixtureChanged;
use Tests\Fixtures\EventProducers\Events\FixtureFinished;
use Tests\Fixtures\EventProducers\Events\FixtureHeld;
use Tests\Fixtures\EventProducers\Models\FixtureTask;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A migrated event has one producer, its model: every send of an event is the raise of its owning model method or a
 * producer its area's list in tests/Architecture/EventOwnerScan names, so a new, moved or duplicate send fails. A migrated
 * fact carries a payload a queue can hold.
 */
#[TimeLimit(seconds: 30, reason: 'It parses every PHP file of app and the domains.')]
final class EventOwnerTest extends TestCase
{
    private const string HOW_TO_FIX = "Send each event only from its expected producer (%s):\n";

    /**
     * The guideline a failure points to.
     */
    private const string GUIDELINE = '.ai/guidelines/models-raise-their-events.md';

    /**
     * The file that releases migrated facts after the commit, the one place allowed to send them; a fact with no row
     * to raise on is deferred with $this->afterCommit(...), which counts as its producer's send.
     */
    private const string BUS_PUBLISHER = 'app/Bus/Publication.php';

    private const string FIXTURES = 'tests/Fixtures/EventProducers';

    public function test_every_event_is_sent_only_by_its_expected_owners(): void
    {
        $expected = EventOwnerScan::expected(base_path());
        $reach = CommandReach::of($this->app->make(CommandRegistry::class), base_path(), $this->app);
        $violations = EventOwnerScan::across(base_path(), $expected, $reach->handlersByFile)
            ->violations($expected, self::BUS_PUBLISHER);

        $this->assertNoResults(
            $violations,
            sprintf(self::HOW_TO_FIX, self::GUIDELINE).implode("\n", $violations),
        );
    }

    public function test_the_fixtures_break_the_expected_owners_where_they_should(): void
    {
        $expected = [
            FixtureFinished::class => [
                'role' => EventRole::RecordFact,
                'owner' => 'FixtureTask::finish',
                'migrated' => true,
                'builders' => [],
                'sample' => fn () => new FixtureFinished('task'),
            ],
            FixtureHeld::class => [
                'role' => EventRole::RecordFact,
                'owner' => 'FixtureTask::hold',
                'migrated' => true,
                'builders' => [],
                'sample' => fn () => new FixtureHeld(new FixtureTask()),
            ],
            FixtureChanged::class => [
                'role' => EventRole::CommandFact,
                'migrated' => false,
                'builders' => [self::FIXTURES.'/Senders/Forwarder.php'],
            ],
        ];

        $violations = EventOwnerScan::in(base_path(), [base_path(self::FIXTURES)], $expected)
            ->violations($expected, self::BUS_PUBLISHER);

        $locations = array_map(fn (string $violation) => strtok($violation, ' '), $violations);

        $this->assertSame([
            self::FIXTURES.'/Handlers/FinishFixtureHandler.php:21',
            self::FIXTURES.'/Handlers/ReplyFixtureHandler.php:24',
            self::FIXTURES.'/Models/FixtureTask.php:43',
            self::FIXTURES.'/Senders/OtherSender.php:20',
            self::FIXTURES.'/Senders/OtherSender.php:26',
            self::FIXTURES.'/Senders/OtherSender.php:31',
            self::FIXTURES.'/Senders/YieldingSender.php:31',
            self::FIXTURES.'/Senders/YieldingSender.php:27',
            self::FIXTURES.'/Senders/YieldingSender.php:29',
            'FixtureHeld:',
        ], $locations);
    }
}
