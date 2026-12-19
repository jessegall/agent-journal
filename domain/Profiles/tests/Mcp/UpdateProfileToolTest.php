<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Mcp;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Mcp\Tools\UpdateProfileTool;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\Resources\ProfileResource;

#[ToolTest(UpdateProfileTool::class)]
final class UpdateProfileToolTest extends EngineTestCase
{
    public function test_the_profile_changes(): void
    {
        $profile = $this->profile();

        JournalServer::tool(UpdateProfileTool::class, [
            'profile' => $profile->id,
            'model' => 'opus',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('profiles', [
            'id' => $profile->id,
            'model' => 'opus',
        ]);
    }

    public function test_what_the_profile_allows_changes(): void
    {
        $profile = $this->profile();

        JournalServer::tool(UpdateProfileTool::class, [
            'profile' => $profile->id,
            'access' => [
                'tools' => ['read'],
                'folders' => ['docs'],
            ],
        ])->assertHasNoErrors();

        $access = $this->domain(ProfilesApi::class)->findOrFail($profile->id)->access;

        $this->assertEquals(ProfileAccessData::from([
            'tools' => ['read'],
            'folders' => ['docs'],
        ]), $access);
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
