<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use Domain\Projects\Http\Controllers\AllowFolderAgentsController;
use Domain\Projects\Tests\Support\PostsWithFolderKey;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AllowFolderAgentsController::class)]
final class AllowFolderAgentsControllerTest extends EngineTestCase
{
    use PostsWithFolderKey;

    public function test_the_folder_key_gives_the_key_of_the_agents(): void
    {
        [$project, $code] = $this->waitingProjectWithoutFolder($this->actor());

        $this->sendReport($project, $code);

        $folderKey = $this->linkOf($project)->key()->get();
        $allowed = $this->postWith($folderKey, '/projects/link/agents');
        $agentsKey = $this->agentsKeyOf($project);

        $allowed->assertOk()->assertContent("key={$agentsKey}\n");

        $this->postWith($agentsKey, '/folder-work/next')->assertNoContent();
    }

    public function test_the_key_of_the_agents_allows_none(): void
    {
        $project = $this->projectWithFolderAgents($this->actor());

        $this->postWith($this->agentsKeyOf($project), '/projects/link/agents')->assertUnauthorized();
    }
}
