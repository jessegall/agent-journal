<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Mcp\Tools\DeleteProfileTool;
use Domain\Profiles\ProfilesStore;
use Domain\Profiles\Resources\ProfileResource;

#[Tests(DeleteProfileTool::class)]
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

        return $this->domain(ProfilesStore::class)->create(CreateProfileData::from([
            'name' => 'Worker',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Write the code the task asks for.',
        ]));
    }
}
