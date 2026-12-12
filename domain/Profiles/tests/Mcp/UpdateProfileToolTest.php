<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Mcp\Tools\UpdateProfileTool;
use Domain\Profiles\ProfilesStore;
use Domain\Profiles\Resources\ProfileResource;

#[Tests(UpdateProfileTool::class)]
final class UpdateProfileToolTest extends EngineTestCase
{
    public function test_the_profile_changes(): void
    {
        $profile = $this->profile();

        JournalServer::tool(UpdateProfileTool::class, [
            'profile' => $profile->id,
            'model' => 'opus',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('profiles', ['id' => $profile->id, 'model' => 'opus']);
    }

    private function profile(): ProfileResource
    {
        $this->actor();

        return $this->domain(ProfilesStore::class)->create(CreateProfileData::from([
            'name' => 'Worker',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Write the code the task asks for.',
        ]));
    }
}
