<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Enums\Icon;
use App\Http\Data\DialogReferenceData;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\RequestFolderAccess\RequestFolderAccessCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Http\Pages\ProjectShowPage;
use Domain\Projects\Jobs\InspectFolder;
use Domain\Projects\Resources\ProjectResource;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Testing\Fluent\AssertableJson;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\OpensRecordMenus;

#[TestSubject(ProjectShowPage::class)]
final class ProjectMenuOfDomainsTest extends EngineTestCase
{
    use OpensRecordMenus;

    public function test_the_project_shows_beside_the_list(): void
    {
        $project = $this->project();

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $project->id)
            ->where('detail.component.path', 'components/reader/ProjectReader')
            ->where('reader.meta', "Project {$project->number}")
            ->where('reader.title', 'Agent journal')
            ->where('reader.icon', Icon::Project->value)
            ->where('sections.files.places.0.location', '/Users/someone/projects/agent-journal')
            ->where('reader.contextMenu.mark', $this->opensMenu(
                static fn (AssertableJson $menu): AssertableJson => $menu
                    ->where('groups.1.items.0.label', __('projects.actions.check_files'))
                    ->where('groups.1.items.1.label', __('projects.actions.unlink', ['folder' => 'agent-journal']))
                    ->where('groups.0.items.0.label', __('code.menu.open'))
                    ->where('groups.0.items.1.label', __('projects.actions.start_chat'))
                    ->where(
                        'groups.1.items',
                        fn (Collection $actions): bool => $actions->doesntContain(
                            'action.page.dialog.key',
                            DialogReferenceData::to(RequestFolderAccessCommand::class)->key,
                        ),
                    )
                    ->where('groups.4.items.0.label', 'Delete')
            )));
    }

    /**
     * A project in a folder on the user's machine, created by a signed-in user.
     */
    private function project(): ProjectResource
    {
        config(['projects.host_folder' => '/Users/someone/projects']);

        Bus::fake([InspectFolder::class]);

        $this->actor();

        return $this->dispatch(
            new CreateProjectCommand(
                CreateProjectData::new(name: 'Agent journal', folder: '/Users/someone/projects/agent-journal'),
            ),
        );
    }
}
