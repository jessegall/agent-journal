<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\States;

use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Integrations\Events\ChangeOutcomeUnwritten;
use Domain\Integrations\States\IntegrationsRootState;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IntegrationsRootState::class)]
final class IntegrationsRootStateTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_the_agent_that_prepared_a_change_alone_hears_what_came_of_it(): void
    {
        $agent = $this->agentActor();
        $other = $this->agentActor();

        event(new ChangeOutcomeUnwritten($agent->actorId(), 'notice:1', 'It was sent.', $this->actor()->actorId()));

        $this->assertStringContainsString('It was sent.', $this->toolRequestOf($agent)->context->getOrElse(''));
        $this->assertStringNotContainsString('It was sent.', $this->toolRequestOf($other)->context->getOrElse(''));
    }
}
