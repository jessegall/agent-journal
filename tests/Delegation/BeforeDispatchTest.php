<?php

declare(strict_types=1);

namespace Tests\Delegation;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Delegation\Data\BeforeDispatchConditionData;
use Domain\Delegation\DelegationDomain;
use Domain\Delegation\Triggers\BeforeDispatch;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BeforeDispatch::class)]
#[RequiresOptionalDomain(DelegationDomain::class)]
final class BeforeDispatchTest extends EngineTestCase
{
    public function test_both_ways_of_starting_an_agent_are_held_together_or_one_of_them(): void
    {
        $trigger = $this->app->make(BeforeDispatch::class);

        [$every] = $trigger->rules(new BeforeDispatchConditionData(), 'Read first');
        [$one] = $trigger->rules(BeforeDispatchConditionData::from(['tool' => 'agents_dispatch']), 'Read first');

        $this->assertEqualsCanonicalizing(['agents_dispatch', 'agents_dispatch_many'], $every->condition->journalTools);
        $this->assertSame(['agents_dispatch'], $one->condition->journalTools);
        $this->assertSame([], $trigger->rules(BeforeDispatchConditionData::from(['tool' => 'tasks_create']), 'No'));
    }
}
