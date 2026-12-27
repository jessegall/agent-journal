<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Policies;

use Domain\Integrations\Enums\IntegrationReach;
use Domain\Integrations\Policies\DescribedServicePolicy;
use Domain\Integrations\Tests\Support\SeedsProposals;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DescribedServicePolicy::class)]
final class DescribedServicePolicyTest extends EngineTestCase
{
    use SeedsProposals;

    public function test_the_agent_of_its_chat_uses_the_service_and_only_its_owner_changes_it(): void
    {
        $service = $this->serviceOf($this->approvedIntegration(IntegrationReach::OneChat));
        $policy = $this->app->make(DescribedServicePolicy::class);
        $other = $this->newActor();

        $this->assertTrue($policy->use($this->agent, $service));
        $this->assertTrue($policy->use($this->user, $service));
        $this->assertFalse($policy->use($other, $service));

        $this->assertTrue($policy->update($this->user, $service));
        $this->assertFalse($policy->update($this->agent, $service));
    }
}
