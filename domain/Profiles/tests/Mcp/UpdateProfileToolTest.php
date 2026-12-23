<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Mcp;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Mcp\JournalServer;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Mcp\Tools\UpdateProfileTool;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Profiles\Tests\Support\PicksImages;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(UpdateProfileTool::class)]
final class UpdateProfileToolTest extends EngineTestCase
{
    use PicksImages;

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

        $access = Profile::query()->findOrFail($profile->id)->access;

        $this->assertEquals(ProfileAccessData::from([
            'tools' => ['read'],
            'folders' => ['docs'],
        ]), $access);
    }

    public function test_what_is_left_out_of_the_access_stays(): void
    {
        $profile = $this->profile();

        foreach ([['folders' => ['docs']], ['tools' => ['read']]] as $access) {
            JournalServer::tool(UpdateProfileTool::class, [
                'profile' => $profile->id,
                'access' => $access,
            ])->assertHasNoErrors();
        }

        $access = Profile::query()->findOrFail($profile->id)->access;

        $this->assertEquals(ProfileAccessData::from([
            'tools' => ['read'],
            'folders' => ['docs'],
        ]), $access);
    }

    public function test_the_profile_picks_an_image_and_a_blank_one_leaves_it_on_the_bare_image(): void
    {
        $profile = $this->profile();
        $image = $this->createImage('Go', ['go-toolkit']);

        JournalServer::tool(UpdateProfileTool::class, [
            'profile' => $profile->id,
            'toolkitImageId' => $image->id,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('profiles', ['id' => $profile->id, 'toolkit_image_id' => $image->id]);

        JournalServer::tool(UpdateProfileTool::class, ['profile' => $profile->id, 'toolkitImageId' => ''])
            ->assertHasNoErrors();

        $this->assertDatabaseHas('profiles', ['id' => $profile->id, 'toolkit_image_id' => null]);
    }

    private function profile(): ProfileResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateProfileCommand(
                CreateProfileData::new(
                    name: 'Worker',
                    driver: new ClaudeAccountProvider(),
                    model: 'sonnet',
                    brief: 'Write the code the task asks for.',
                ),
            ),
        );
    }
}
