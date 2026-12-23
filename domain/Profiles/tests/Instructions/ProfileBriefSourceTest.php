<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Instructions;

use Domain\Instructions\InstructionsDomain;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Instructions\ProfileBriefSource;
use Domain\Profiles\Instructions\ProfileInstructionAudience;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;
use Tests\Support\LeavesOutDomains;

#[Tests(ProfileBriefSource::class)]
final class ProfileBriefSourceTest extends EngineTestCase
{
    use LeavesOutDomains;
    use SeedsNativeHosts;

    public function test_the_brief_of_a_profile_still_reaches_its_agents_without_the_instructions_of_users(): void
    {
        $withoutInstructions = $this->domainsWithout(InstructionsDomain::class);

        $this->assertTrue($withoutInstructions->loads(ProfileBriefSource::class));
        $this->assertFalse($withoutInstructions->loads(ProfileInstructionAudience::class));
    }

    public function test_a_subagent_on_the_profile_of_the_main_agent_does_not_read_that_it_is_the_main_agent(): void
    {
        $this->actor();

        $host = $this->host();
        $child = $this->startedChildOf($host, $this->runOf($host->actorId, 'claude'));
        $source = $this->app->make(ProfileBriefSource::class);

        $mainProfile = $this->profile(['isMainAgent' => true, 'brief' => 'You are the main agent.']);

        foreach ([$host->actorId, $child->actorId] as $actorId) {
            $this->dispatch(new AddProfileAgentCommand($mainProfile->id, $actorId));
        }

        $this->assertNotEmpty($source->instructionsFor($host));
        $this->assertSame([], $source->instructionsFor($child));
    }

    public function test_a_subagent_reads_the_brief_of_a_profile_of_its_own(): void
    {
        $this->actor();

        $host = $this->host();
        $child = $this->startedChildOf($host, $this->runOf($host->actorId, 'claude'));
        $source = $this->app->make(ProfileBriefSource::class);

        $this->dispatch(
            new AddProfileAgentCommand($this->profile(['brief' => 'Review the change.'])->id, $child->actorId),
        );

        $this->assertSame(['Review the change.'], array_column($source->instructionsFor($child), 'text'));
    }
}
