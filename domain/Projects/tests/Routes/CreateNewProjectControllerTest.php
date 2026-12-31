<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use App\Http\Data\DialogReferenceData;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Http\Controllers\CreateNewProjectController;
use Domain\Projects\Http\Dialogs\NewProjectDialog;
use Domain\Projects\Jobs\PrepareProjectRepository;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ChatDomain::class)]
#[TestSubject(CreateNewProjectController::class)]
final class CreateNewProjectControllerTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_the_name_becomes_a_project_with_its_own_repository_and_the_step_goes_on(): void
    {
        $this->actor();

        $this->agentsDocker();

        Queue::fake([PrepareProjectRepository::class]);

        $response = $this->from(route('projects.index'))->post(route('projects.new.store'), [
            'name' => 'Garden planner',
            'nextDialog' => DialogReferenceData::to(NewProjectDialog::class)->key,
        ]);

        $project = Project::query()->newestNumberFirst()->option()->get();

        $response->assertRedirect(route('projects.index'))->assertInertiaFlash('dialog.recordId', $project->id);

        $this->assertSame('Garden planner', $project->name);
        $this->assertSame(StorageOperationType::PrepareRepository, $project->allOperations()->sole()->type);
    }

    public function test_a_remote_and_its_branch_make_a_clone_of_it(): void
    {
        $this->actor();

        $this->agentsDocker();

        Queue::fake([PrepareProjectRepository::class]);

        $this->from(route('projects.index'))->post(route('projects.new.store'), [
            'name' => 'Atlas',
            'remote' => 'https://github.com/octo-test/atlas.git',
            'branch' => 'version-6',
            'nextDialog' => DialogReferenceData::to(NewProjectDialog::class)->key,
        ]);

        $project = Project::query()->newestNumberFirst()->option()->get();

        $this->assertSame('https://github.com/octo-test/atlas.git', $project->remote->get());
        $this->assertSame('version-6', $project->branch->get());
        $this->assertSame(StorageOperationType::PrepareRepository, $project->allOperations()->sole()->type);
    }

    public function test_a_remote_without_a_branch_is_refused(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->from(route('projects.index'))
            ->post(route('projects.new.store'), [
                'name' => 'Atlas',
                'remote' => 'https://github.com/octo-test/atlas.git',
                'nextDialog' => DialogReferenceData::to(NewProjectDialog::class)->key,
            ])
            ->assertSessionHasErrors('branch');

        $this->assertSame(0, Project::query()->count());
    }

    public function test_without_a_dialog_the_step_goes_on_to_the_address_and_without_either_it_is_refused(): void
    {
        $this->actor();
        $this->agentsDocker();
        $this->withExceptionHandling();

        Queue::fake([PrepareProjectRepository::class]);

        $this->from(route('projects.index'))
            ->post(route('projects.new.store'), [
                'name' => 'Garden planner',
                'next' => '/projects',
                'nextDialog' => '',
            ])
            ->assertRedirect('/projects')
            ->assertInertiaFlashMissing('dialog');

        $this->from(route('projects.index'))
            ->post(route('projects.new.store'), [
                'name' => 'Kitchen planner',
                'nextDialog' => '',
            ])
            ->assertSessionHasErrors(['next', 'nextDialog']);

        $this->assertSame(1, Project::query()->count());
    }

    public function test_from_add_project_the_answer_opens_a_new_chat_about_the_project(): void
    {
        $this->actor();
        $this->agentsDocker();

        Queue::fake([PrepareProjectRepository::class]);

        $response = $this->from(route('projects.index'))
            ->post(route('projects.new.store', ['opensChat' => 1]), [
                'name' => 'Garden planner',
                'next' => '/projects',
            ]);

        $project = Project::query()->firstOrFail();

        $response->assertRedirect(route('chats.new', ['project' => $project->id]));
    }

    public function test_a_blank_name_is_refused_and_no_project_is_made(): void
    {
        $this->actor();

        $this->withExceptionHandling()
            ->from(route('projects.index'))
            ->post(route('projects.new.store'), [
                'name' => '',
                'nextDialog' => DialogReferenceData::to(NewProjectDialog::class)->key,
            ])
            ->assertRedirect(route('projects.index'))
            ->assertSessionHasErrors('name');

        $this->assertFalse(Project::query()->exists());
    }
}
