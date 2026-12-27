<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Http\Pages\DeletedProjectsPage;
use Domain\Projects\Jobs\RemoveProjectLeftover;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeletedProjectsPage::class)]
final class DeletedProjectsPageTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_a_deleted_project_with_a_backup_is_found_by_its_old_name_and_offers_its_restore(): void
    {
        $this->actor();

        $project = $this->readyProject();

        $this->writtenBackup($project, $this->fakeSecrets());

        Bus::fake([RemoveProjectLeftover::class]);

        $deleted = $this->dispatch(new DeleteProjectCommand($project->id, DeleteProjectData::new()));

        $label = __('projects.pages.deleted_projects.item', [
            'name' => $project->name,
            'number' => $project->number,
        ]);

        $this->get(
            route('projects.deleted', ['search' => $project->name]),
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.key', $deleted->id)
            ->where('breadcrumbs.0.href', route('projects.index'))
            ->where('results.items.0.label', $label)
            ->where('results.items.0.actions.0.label', __('projects.pages.deleted_projects.restore')));

        $this->get(
            route('projects.deleted', ['search' => 'nothing like it']),
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items', []));
    }
}
