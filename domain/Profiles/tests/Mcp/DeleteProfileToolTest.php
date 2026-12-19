<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Mcp;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Mcp\Tools\DeleteProfileTool;
use Domain\Profiles\Resources\ProfileResource;

#[ToolTest(DeleteProfileTool::class)]
final class DeleteProfileToolTest extends EngineTestCase
{
    public function test_the_profile_goes(): void
    {
        $profile = $this->profile();

        JournalServer::tool(DeleteProfileTool::class, ['profile' => $profile->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('profiles', ['id' => $profile->id]);
    }

    private function profile(): ProfileResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateProfileCommand(
                CreateProfileData::new(
                    name: 'Worker',
                    program: new ClaudeAccountProvider(),
                    model: 'sonnet',
                    brief: 'Write the code the task asks for.',
                ),
            ),
        );
    }
}
