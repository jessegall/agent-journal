<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\EventOwnerScan;
use Tests\Architecture\Validators\EventOwnerValidator;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A migrated event has one producer, its model: every send of an event is the raise of its owning model method or a
 * producer its area's list in tests/Architecture/EventOwners names, so a new, moved or duplicate send fails. A migrated
 * fact carries a payload a queue can hold.
 */
#[TimeLimit(seconds: 30, reason: 'It reads the parsed files of app and the domains.')]
final class EventOwnerTest extends TestCase
{
    private const string HOW_TO_FIX = "Send each event only from its expected producer (%s):\n";

    /**
     * The guideline a failure points to.
     */
    private const string GUIDELINE = '.ai/guidelines/models-raise-their-events.md';

    private const string FIXTURES = 'tests/Fixtures/EventProducers';

    public function test_every_event_is_sent_only_by_its_expected_owners(): void
    {
        $violations = ArchitectureTester::findingsOf(EventOwnerValidator::class);

        $this->assertNoResults(
            $violations,
            sprintf(self::HOW_TO_FIX, self::GUIDELINE).implode("\n", $violations),
        );
    }

    public function test_a_migrated_fact_payload_survives_serialize_and_unserialize(): void
    {
        $faults = [];

        foreach (EventOwnerScan::expected(base_path()) as $event => $expectation) {
            $sample = $expectation['sample'] ?? null;

            if (! ($expectation['migrated'] ?? false) || $sample === null) {
                continue;
            }

            $instance = $sample();

            if (unserialize(serialize($instance)) != $instance) {
                $faults[] = class_basename($event).': its payload differs after serialize and unserialize';
            }
        }

        $this->assertNoResults($faults);
    }

    public function test_the_fixtures_break_the_expected_owners_where_they_should(): void
    {
        $facts = self::validatorFindings(EventOwnerValidator::class, [self::FIXTURES]);

        $violations = new EventOwnerValidator()->validate($facts);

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
