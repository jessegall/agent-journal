<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Validators\FluentChainValidator;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A fluent chain keeps one subject: no public method of a fluent class in tests/Support or app hands back
 * another fluent class, unless it is a getter that ends the chain, and no verb names an inner subject.
 */
#[TimeLimit(seconds: 60, reason: 'It reflects every class of app and tests/Support.')]
final class FluentChainsTest extends TestCase
{
    private const string HOW_TO_FIX = 'Open the inner subject in a closure that receives it:';

    public function test_no_fluent_class_switches_its_chain_or_flattens_an_inner_subject(): void
    {
        $facts = self::validatorFindings(FluentChainValidator::class, ['app', 'tests/Support']);

        $this->assertNoResults(FluentChainValidator::faultsOf($facts), self::HOW_TO_FIX);
    }

    public function test_a_flattened_verb_and_a_switching_call_are_found_by_name(): void
    {
        $facts = self::validatorFindings(FluentChainValidator::class, ['tests/Fixtures/FluentChains']);
        $faults = FluentChainValidator::faultsOf($facts);

        $this->assertCount(2, $faults);
        $this->assertStringStartsWith('SampleJournal::releaseTurnsOnTestHost', $faults[0]);
        $this->assertStringStartsWith('SampleJournal::sampleHost', $faults[1]);
    }
}
