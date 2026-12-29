<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Mcp;

use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Mcp\JournalServer;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Mcp\Tools\UpdateProfileTool;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Tests\Support\PicksImages;
use Domain\Profiles\Tests\Support\SeedsOwnProfiles;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateProfileTool::class)]
final class UpdateProfileToolTest extends EngineTestCase
{
    use PicksImages;
    use SeedsOwnProfiles;

    public function test_the_profile_changes(): void
    {
        $profile = $this->profile();

        JournalServer::tool(UpdateProfileTool::class, [
            'profile' => $profile->id,
            'model' => 'opus',
        ])->assertHasNoErrors();

        $this->assertSame('opus', Profile::query()->findOrFail($profile->id)->model);
    }

    public function test_another_driver_takes_the_profiles_own_choice_for_it_unless_one_is_named(): void
    {
        $profile = $this->profile();

        JournalServer::tool(UpdateProfileTool::class, ['profile' => $profile->id, 'driver' => 'codex'])
            ->assertHasNoErrors();

        $this->assertSame($profile->choices[1]->model, Profile::query()->findOrFail($profile->id)->model);

        JournalServer::tool(UpdateProfileTool::class, [
            'profile' => $profile->id,
            'driver' => 'claude',
            'model' => 'haiku',
        ])->assertHasNoErrors();

        $this->assertSame('haiku', Profile::query()->findOrFail($profile->id)->model);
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
}
