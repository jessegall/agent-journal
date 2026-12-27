<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Profiles\Mcp\Tools\DeleteProfileTool;
use Domain\Profiles\Tests\Support\SeedsOwnProfiles;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteProfileTool::class)]
final class DeleteProfileToolTest extends EngineTestCase
{
    use SeedsOwnProfiles;

    public function test_the_profile_goes(): void
    {
        $profile = $this->profile();

        JournalServer::tool(DeleteProfileTool::class, ['profile' => $profile->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('profiles', ['id' => $profile->id]);
    }
}
