<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use Domain\Projects\Http\Controllers\StopFolderAgentsController;
use Domain\Projects\Tests\Support\PostsWithFolderKey;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StopFolderAgentsController::class)]
final class StopFolderAgentsControllerTest extends EngineTestCase
{
    use PostsWithFolderKey;

    public function test_the_folder_key_ends_the_key_of_the_agents(): void
    {
        $project = $this->projectWithFolderAgents($this->actor());
        $folderKey = $this->linkOf($project)->key()->get();
        $agentsKey = $this->agentsKeyOf($project);

        $this->postWith($agentsKey, '/projects/link/agents/end')->assertUnauthorized();
        $this->postWith($agentsKey, '/folder-work/next')->assertNoContent();

        $this->postWith($folderKey, '/projects/link/agents/end')->assertNoContent();
        $this->postWith($agentsKey, '/folder-work/next')->assertUnauthorized();
    }
}
