<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Projects\Exceptions\CheckoutFileRefused;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\ConfirmProjectCheckout\ConfirmProjectCheckoutCommand;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Commands\WriteProjectInstructions\WriteProjectInstructionsCommand;
use Domain\Projects\Data\ConfirmProjectCheckoutData;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Data\WriteProjectInstructionsData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;

#[Tests(WriteProjectInstructionsCommand::class)]
final class WriteProjectInstructionsTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_the_agents_instruction_file_is_written_while_no_agent_writes_in_its_folder(): void
    {
        $this->actor();

        [$project, $agent] = $this->agentInProject();
        $docker = $this->agentsDocker();

        $docker->output = "written\n";

        $checkout = $this->dispatch(new WriteProjectInstructionsCommand($project->id, $agent->getKey(), $this->edit()));

        $this->assertSame($agent->getKey(), $checkout->actorId);
        $this->assertSame('CLAUDE.md', $docker->startedContainers[0]->environment['FILE']);
    }

    public function test_a_folder_an_agent_writes_in_now_is_refused_with_its_name(): void
    {
        $this->actor();

        [$project, $agent] = $this->agentInProject();
        $folderId = Project::query()->findOrFail($project->id)->getFolderStorage()->id;
        $lockData = CreateStorageLockData::from(['holderName' => 'Ada']);

        $this->dispatch(new CreateStorageLockCommand($project->id, $folderId, $agent->getKey(), $lockData));

        $this->expectExceptionObject(ProjectRefused::folderLockedBy('Ada'));

        $this->dispatch(new WriteProjectInstructionsCommand($project->id, $agent->getKey(), $this->edit()));
    }

    public function test_a_file_changed_since_it_was_opened_is_refused(): void
    {
        $this->actor();

        [$project, $agent] = $this->agentInProject();
        $docker = $this->agentsDocker();

        $docker->output = "changed\n";

        $this->expectExceptionObject(CheckoutFileRefused::changed('CLAUDE.md'));

        $this->dispatch(new WriteProjectInstructionsCommand($project->id, $agent->getKey(), $this->edit()));
    }

    /**
     * The new text of CLAUDE.md, opened while it was empty.
     */
    private function edit(): WriteProjectInstructionsData
    {
        return WriteProjectInstructionsData::from([
            'path' => 'CLAUDE.md',
            'seenHash' => hash('sha256', ''),
            'text' => '#Rules',
        ]);
    }

    /**
     * A ready project and an actor with a prepared checkout of its folder.
     *
     * @return array{0: Project, 1: Actor}
     */
    private function agentInProject(): array
    {
        $project = $this->readyProject();
        $agent = $this->newActor();
        $data = CreateProjectCheckoutData::from(['mode' => FolderMode::ProjectFolder]);
        $created = $this->asActor($agent, fn () => $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data)));
        $checkout = Project::query()->findOrFail($project->id)->getCheckout($created->id);
        $confirmData = ConfirmProjectCheckoutData::from(['commit' => str_repeat('a', 40), 'branch' => 'main']);

        $this->dispatch(new ConfirmProjectCheckoutCommand($project->id, $checkout->id, $checkout->operation_id, $checkout->generation, $confirmData));

        return [
            $project,
            $agent,
        ];
    }
}
