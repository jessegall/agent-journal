<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Data\AddProjectDialogData;
use Domain\Projects\Http\Pages\AddProject\AddProjectPage;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;

#[PageTest(AddProjectPage::class)]
final class AddProjectPageTest extends EngineTestCase
{
    public function test_the_projects_page_opens_with_the_add_project_dialog_whose_ways_stay_on_the_page(): void
    {
        $this->actor();

        $this->get(route('projects.add'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('openedDialog', AddProjectDialogData::DIALOG)
            ->where('frame.dialogs', fn (Collection $dialogs): bool => $dialogs->contains('name', AddProjectDialogData::DIALOG))
            ->where('addProject.options', fn (Collection $options): bool => $options->contains('href', route('projects.add.folder'))));
    }

    public function test_the_list_alone_opens_no_dialog(): void
    {
        $this->actor();

        $this->get(route('projects.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('openedDialog', null));
    }
}
