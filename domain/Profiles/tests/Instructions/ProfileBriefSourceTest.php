<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Instructions;

use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Instructions\InstructionsDomain;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Instructions\ProfileBriefSource;
use Domain\Profiles\Instructions\ProfileInstructionAudience;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\LeavesOutDomains;

#[TestSubject(ProfileBriefSource::class)]
final class ProfileBriefSourceTest extends EngineTestCase
{
    use LeavesOutDomains;
    use SeedsAssignments;
    use SeedsProfiles;

    public function test_the_brief_of_a_profile_still_reaches_its_agents_without_the_instructions_of_users(): void
    {
        $withoutInstructions = $this->domainsWithout(InstructionsDomain::class);

        $this->assertTrue($withoutInstructions->loads(ProfileBriefSource::class));
        $this->assertFalse($withoutInstructions->loads(ProfileInstructionAudience::class));
    }

    public function test_an_agent_that_was_handed_work_does_not_read_that_it_is_the_main_agent(): void
    {
        $this->actor();

        [$parent, $child] = $this->assignedFamily();

        $source = $this->app->make(ProfileBriefSource::class);

        $mainProfile = $this->profile(['isMainAgent' => true, 'brief' => 'You are the main agent.']);

        foreach ([$parent->actorId, $child->actorId] as $actorId) {
            $this->dispatch(new AddProfileAgentCommand($mainProfile->id, $actorId));
        }

        $this->assertNotEmpty($source->instructionsFor($parent));
        $this->assertSame([], $source->instructionsFor($child));
    }

    public function test_an_agent_that_was_handed_work_reads_the_brief_of_a_profile_of_its_own(): void
    {
        $this->actor();

        [, $child] = $this->assignedFamily();

        $source = $this->app->make(ProfileBriefSource::class);

        $this->dispatch(
            new AddProfileAgentCommand($this->profile(['brief' => 'Review the change.'])->id, $child->actorId),
        );

        $this->assertSame(['Review the change.'], array_column($source->instructionsFor($child), 'text'));
    }
}
