<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use Domain\Terminals\Support\AgentPriorityGauge;
use Domain\Terminals\Support\LowPriorityAgents;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentPriorityGauge::class)]
final class AgentPriorityGaugeTest extends EngineTestCase
{
    public function test_it_counts_the_agents_that_reported_a_low_priority_lately(): void
    {
        $this->freezeTime();

        $gauge = $this->app->make(AgentPriorityGauge::class);
        $agents = $this->app->make(LowPriorityAgents::class);

        $this->assertFalse($gauge->read()->get()->isOverLimit());

        $agents->record('01JACTORAAAAAAAAAAAAAAAAAA');
        $agents->record('01JACTORAAAAAAAAAAAAAAAAAA');

        $this->travel(90)->seconds();

        $agents->record('01JACTORBBBBBBBBBBBBBBBBBB');

        $reading = $gauge->read()->get();

        $this->assertSame(2.0, (float) $reading->value);
        $this->assertTrue($reading->isOverLimit());
        $this->assertCount(2, $reading->causes);

        $this->travel(60)->seconds();

        $this->assertSame(1.0, (float) $gauge->read()->get()->value);
    }
}
