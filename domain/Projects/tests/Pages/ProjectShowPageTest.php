<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Actions\ReaderActionAddress;
use Domain\Projects\Commands\RequestFolderAccess\RequestFolderAccessCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Enums\ProjectLinkStatus;
use Domain\Projects\Http\Pages\ProjectShowPage;
use Domain\Projects\Jobs\InspectFolder;
use Domain\Projects\ProjectsApi;
use Domain\Projects\Resources\ProjectResource;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

#[Tests(ProjectShowPage::class)]
final class ProjectShowPageTest extends EngineTestCase
{
    public function test_the_project_shows_beside_the_list(): void
    {
        $project = $this->project();

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $project->id)
            ->where('frame.slotComponent.path', 'components/reader/RecordReader')
            ->where('reader.meta', "Project {$project->number}")
            ->where('reader.title', 'Agent journal')
            ->where('reader.sections.0.lines.0.text', '/Users/someone/projects/agent-journal')
            ->where('reader.sections.0.lines.0.note', fn (string $note): bool => str_starts_with($note, __('projects.reader.on_server')))
            ->where('reader.menu.groups.1.items.0.label', __('projects.actions.check_files'))
            ->where('reader.menu.groups.1.items.1.action.page.dialog', 'projects.connect')
            ->where('reader.menu.groups.1.items.2.action.page.dialog', 'projects.link')
            ->where('reader.menu.groups.1.items.3.label', __('projects.actions.unlink', ['folder' => 'agent-journal']))
            ->where('reader.menu.groups.4.items.0.label', 'Delete')
            ->where('reader.menu.forms.0.dialog', 'projects.connect'));
    }

    public function test_a_folder_waiting_for_access_shows_the_line_to_run_and_cancel(): void
    {
        $project = $this->project();
        $folder = sys_get_temp_dir().'/exports-'.Str::random(8);

        config(['project-exports.asked' => "{$folder}/asked.list"]);

        $this->post(ReaderActionAddress::of(RequestFolderAccessCommand::class, $project->id), ['folder' => '/srv/work/atlas']);

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.fields', fn (Collection $fields): bool => $fields->contains('label', __('projects.reader.run_on_server')))
            ->where('reader.menu.groups.1.items', fn (Collection $actions): bool => $actions->contains('label', __('projects.actions.cancel_access'))));
    }

    public function test_the_folder_field_reads_folders_only_when_its_picker_opens(): void
    {
        $project = $this->project();

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.menu.forms.0.fields.0.type', 'folder')
            ->missing('folderListing')
            ->reloadOnly('folderListing', fn (AssertableInertia $reload) => $reload->has('folderListing.path')));
    }

    public function test_an_unknown_project_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/projects/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    public function test_a_project_waiting_for_its_folder_says_so(): void
    {
        $project = $this->project();

        $this->post("/projects/{$project->id}/link");

        $this->get("/projects/{$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.state.label', ProjectLinkStatus::Waiting->label()));
    }

    private function project(): ProjectResource
    {
        config(['journal.projects.host_folder' => '/Users/someone/projects']);
        Bus::fake([InspectFolder::class]);

        $this->actor();

        return $this->domain(ProjectsApi::class)->create(CreateProjectData::from([
            'name' => 'Agent journal',
            'folder' => '/Users/someone/projects/agent-journal',
        ]));
    }
}
