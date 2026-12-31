<?php

declare(strict_types=1);

namespace Tests\Projects;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\Enums\HookDecision;
use Domain\Profiles\ProfilesDomain;
use Domain\Profiles\States\ProfileRootState;
use Domain\Profiles\Tests\Support\DrivesProfiledAgent;
use Domain\Projects\ProjectsDomain;
use Domain\Projects\Tests\Support\SeedsAgentProjects;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ProfilesDomain::class)]
#[RequiresOptionalDomain(ProjectsDomain::class)]
#[TestSubject(ProfileRootState::class)]
final class ReadingAgentWithCopyTest extends EngineTestCase
{
    use DrivesProfiledAgent;
    use SeedsAgentProjects;

    public function test_a_main_agent_on_a_reading_profile_that_may_write_its_folder_sends_no_form(): void
    {
        $this->actor();

        $agent = $this->agentWithProjects($this->readyProject());

        $this->agent = $this->app->make(ActorResolver::class)->actorOf($agent->actorId);
        $this->limitTo(['onlyReads' => true]);

        $this->assertSame(HookDecision::Deny, $this->runLine('curl -d a=1 http://localhost:8000/book')->decision);
    }
}
