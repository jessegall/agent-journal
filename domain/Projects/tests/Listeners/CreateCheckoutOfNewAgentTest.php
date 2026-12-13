<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Listeners;

use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Events\AgentCreated;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Listeners\CreateCheckoutOfNewAgent;
use Domain\Projects\Tests\Support\SeedsStorage;
use PhpOption\None;
use PhpOption\Some;

#[Tests(CreateCheckoutOfNewAgent::class)]
final class CreateCheckoutOfNewAgentTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_an_agent_created_on_a_project_gets_the_folder_it_chose_as_itself(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $agentActorId = $this->newActor()->getKey();
        $event = new AgentCreated('01JAGENT', $agentActorId, 1, 'Agent 1', new Some($project->id), FolderMode::SeparateCopy);

        $this->app->call([$this->app->make(CreateCheckoutOfNewAgent::class), 'handle'], ['event' => $event]);

        $checkout = $project->allCheckouts()->sole();

        $this->assertSame($agentActorId, $checkout->actor_id);
        $this->assertSame(FolderMode::SeparateCopy, $checkout->mode);
        $this->assertSame(ProjectCheckoutStatus::Preparing, $checkout->status);
    }

    public function test_an_agent_without_a_project_gets_no_checkout(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $event = new AgentCreated('01JAGENT', $this->newActor()->getKey(), 1, 'Agent 1', None::create(), FolderMode::ProjectFolder);

        $this->app->call([$this->app->make(CreateCheckoutOfNewAgent::class), 'handle'], ['event' => $event]);

        $this->assertFalse($project->hasCheckouts());
    }
}
