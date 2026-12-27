<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Policies;

use Domain\Integrations\Policies\IntegrationProposalPolicy;
use Domain\Integrations\Tests\Support\SeedsProposals;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IntegrationProposalPolicy::class)]
final class IntegrationProposalPolicyTest extends EngineTestCase
{
    use SeedsProposals;

    public function test_the_agent_and_its_user_see_a_proposal_and_only_the_user_decides(): void
    {
        $proposal = $this->proposal();
        $policy = new IntegrationProposalPolicy();
        $other = $this->newActor();

        $this->assertTrue($policy->view($this->agent, $proposal));
        $this->assertTrue($policy->view($this->user, $proposal));
        $this->assertFalse($policy->view($other, $proposal));

        $this->assertTrue($policy->update($this->user, $proposal));
        $this->assertFalse($policy->update($this->agent, $proposal));
    }
}
