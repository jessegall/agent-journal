<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use Domain\Profiles\Commands\SwitchProfileInstruction\SwitchProfileInstructionCommand;
use Domain\Profiles\Data\SwitchProfileInstructionData;
use Domain\Profiles\Events\ProfileInstructionSwitched;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(SwitchProfileInstructionCommand::class)]
final class SwitchProfileInstructionTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_an_instruction_is_left_out_for_the_agents_of_the_profile_and_given_again(): void
    {
        $this->actor();

        $profile = $this->profile();

        $this->recordEvents();

        $without = $this->dispatch(new SwitchProfileInstructionCommand($profile->id, SwitchProfileInstructionData::from([
            'instructionKey' => 'access',
        ])));

        $this->assertContains('access', $without->excludedInstructions);
        $this->assertRaised(ProfileInstructionSwitched::class);

        $with = $this->dispatch(new SwitchProfileInstructionCommand($profile->id, SwitchProfileInstructionData::from([
            'instructionKey' => 'access',
            'isGiven' => true,
        ])));

        $this->assertNotContains('access', $with->excludedInstructions);
    }
}
