<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Instructions;

use Domain\Instructions\InstructionsDomain;
use Domain\Profiles\Instructions\ProfileBriefSource;
use Domain\Profiles\Instructions\ProfileInstructionAudience;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;
use Tests\Support\LeavesOutDomains;

#[Tests(ProfileBriefSource::class)]
final class ProfileBriefSourceTest extends EngineTestCase
{
    use LeavesOutDomains;

    public function test_the_brief_of_a_profile_still_reaches_its_agents_without_the_instructions_of_users(): void
    {
        $withoutInstructions = $this->domainsWithout(InstructionsDomain::class);

        $this->assertTrue($withoutInstructions->loads(ProfileBriefSource::class));
        $this->assertFalse($withoutInstructions->loads(ProfileInstructionAudience::class));
    }
}
