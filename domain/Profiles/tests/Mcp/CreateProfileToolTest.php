<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Profiles\Mcp\Tools\CreateProfileTool;
use Domain\Profiles\Tests\Support\PicksImages;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateProfileTool::class)]
final class CreateProfileToolTest extends EngineTestCase
{
    use PicksImages;

    public function test_a_profile_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateProfileTool::class, [
            'name' => 'Worker',
            'driver' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Write the code the task asks for.',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('profiles', ['name' => 'Worker']);
    }

    public function test_a_profile_is_created_with_the_image_its_agents_start_on(): void
    {
        $this->actor();

        $image = $this->createImage('Go', ['go-toolkit']);

        JournalServer::tool(CreateProfileTool::class, [
            'name' => 'Go worker',
            'driver' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Write the code the task asks for.',
            'toolkitImageId' => $image->id,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('profiles', ['name' => 'Go worker', 'toolkit_image_id' => $image->id]);
    }

    public function test_a_model_of_a_different_driver_is_refused(): void
    {
        $this->actor();

        JournalServer::tool(CreateProfileTool::class, [
            'name' => 'Worker',
            'driver' => 'codex',
            'model' => 'sonnet',
            'brief' => 'Write the code the task asks for.',
        ])->assertHasErrors();

        $this->assertDatabaseCount('profiles', 0);
    }

    public function test_a_missing_image_is_refused(): void
    {
        $this->actor();

        JournalServer::tool(CreateProfileTool::class, [
            'name' => 'Worker',
            'driver' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Write the code the task asks for.',
            'toolkitImageId' => '01H00000000000000000000000',
        ])->assertHasErrors()->assertSee(__('core.policy.choice_gone'));

        $this->assertDatabaseCount('profiles', 0);
    }
}
