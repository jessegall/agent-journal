<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Http\Pages\AddProject\AddProjectPage;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;

#[PageTest(AddProjectPage::class)]
final class AddProjectPageTest extends EngineTestCase
{
    public function test_adding_a_project_is_a_dialog_page_with_a_card_for_each_way(): void
    {
        $this->actor();

        $this->get(route('projects.add'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('dialog/Index')
            ->where('dialog.title', __('projects.add_project_dialog.title'))
            ->where('dialog.closeHref', route('projects.index'))
            ->where('body.path', 'components/project/AddProjectChoice')
            ->where('addProject.line', __('projects.add_project_dialog.line'))
            ->where('addProject.options', fn (Collection $options): bool => $options->contains('href', route('projects.add.folder'))));
    }

    public function test_the_list_alone_opens_no_dialog(): void
    {
        $this->actor();

        $this->get(route('projects.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('openedDialog', null));
    }
}
