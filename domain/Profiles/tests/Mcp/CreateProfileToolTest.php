<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Profiles\Mcp\Tools\CreateProfileTool;

#[Tests(CreateProfileTool::class)]
final class CreateProfileToolTest extends EngineTestCase
{
    public function test_a_profile_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateProfileTool::class, [
            'name' => 'Worker',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Write the code the task asks for.',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('profiles', ['name' => 'Worker']);
    }
}
