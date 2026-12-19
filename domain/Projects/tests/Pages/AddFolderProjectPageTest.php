<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Data\FolderPickerData;
use Domain\Projects\Enums\FolderLinkWay;
use Domain\Projects\Http\Pages\AddProject\AddFolderProjectPage;
use Domain\Projects\Http\Requests\ConnectFolderRequest;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SharesHomeFolder;
use Inertia\Testing\AssertableInertia;

#[PageTest(AddFolderProjectPage::class)]
final class AddFolderProjectPageTest extends EngineTestCase
{
    use SharesHomeFolder;

    public function test_the_folder_step_opens_in_the_dialog_over_the_projects_with_the_setup_s_ways(): void
    {
        $this->actor();

        $this->shareHomeFolder();

        $this->get(route('projects.add.folder'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('dialog/Index')
            ->where('dialog.title', __('projects.add_project_dialog.title'))
            ->where('body.path', 'components/setups/FolderStep')
            ->where('layout.title', FolderPickerData::title())
            ->where('layout.options.0.choice', FolderLinkWay::Picker->value)
            ->where('layout.options.1.choice', FolderLinkWay::Command->value)
            ->where('layout.back.href', route('projects.add').'?back=1')
            ->where('folder.isBridgeOn', true)
            ->where(
                'connectedHref',
                route('projects.add.connected', ['project' => ConnectFolderRequest::MADE_RECORD], absolute: false),
            )
            ->where('commandStepHref', route('projects.add.local', absolute: false))
            ->missing('folderListing'));
    }

    public function test_the_picker_reads_the_folders_without_leaving_the_projects_page(): void
    {
        $this->actor();

        $home = $this->shareHomeFolder();

        $this->get(route('projects.add.folder'))->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('folderListing', fn (AssertableInertia $reload) => $reload
                ->where('folderListing.path', $home)
                ->where('folderListing.folders', [$home.'/code'])));
    }

    public function test_choosing_a_folder_makes_the_project_and_goes_on_to_the_dialog_s_last_step(): void
    {
        $this->actor();

        $home = $this->shareHomeFolder();
        $next = route('projects.add.connected', ['project' => ConnectFolderRequest::MADE_RECORD], absolute: false);

        $response = $this->post(route('setup.connect.folder.store'), [
            'folder' => $home.'/code/site',
            'next' => $next,
        ]);

        $project = Project::query()->firstOrFail();

        $response->assertRedirect(route('projects.add.connected', $project->id));

        $this->assertSame('site', $project->name);
    }

    public function test_a_next_address_on_another_site_is_refused(): void
    {
        $this->withExceptionHandling();

        $this->actor();

        $home = $this->shareHomeFolder();

        $this->post(route('setup.connect.folder.store'), [
            'folder' => $home.'/code/site',
            'next' => '//elsewhere.test/',
        ])
            ->assertSessionHasErrors('next');
    }
}
