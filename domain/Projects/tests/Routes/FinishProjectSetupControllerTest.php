<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Setups\Enums\SetupRunStatus;
use App\Engine\Setups\Models\SetupRun;
use App\Engine\Setups\SetupRegistry;
use Domain\Chat\ChatDomain;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Http\Controllers\FinishProjectSetupController;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FinishProjectSetupController::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class FinishProjectSetupControllerTest extends EngineTestCase
{
    public function test_the_setup_ends_on_a_new_chat_about_the_newest_project(): void
    {
        $actor = $this->actor();
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Garden planner')));

        $this->get(route('setup.finish'))->assertRedirect(route('chats.new', ['project' => $project->id]));

        $run = SetupRun::query()->forActorAndSetup($actor->actorId(), SetupRegistry::WELCOME)->firstOrFail();

        $this->assertSame(SetupRunStatus::Completed, $run->status);
    }
}
