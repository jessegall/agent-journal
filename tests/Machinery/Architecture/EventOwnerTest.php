<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Support\EventOwnerScan;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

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
}
