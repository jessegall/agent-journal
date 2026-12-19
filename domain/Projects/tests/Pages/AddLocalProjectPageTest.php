<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Data\LinkCommandData;
use Domain\Projects\Http\Pages\AddProject\AddLocalProjectPage;
use Domain\Projects\Models\Project;
use Inertia\Testing\AssertableInertia;

#[PageTest(AddLocalProjectPage::class)]
final class AddLocalProjectPageTest extends EngineTestCase
{
    public function test_the_command_way_shows_its_command_in_the_dialog_and_waits_for_the_link(): void
    {
        $this->actor();

        $next = route('projects.add.local', absolute: false);

        $this->post(route('setup.connect.local.store'), ['next' => $next])->assertRedirect(route('projects.add.local'));

        $project = Project::query()->firstOrFail();

        $this->get(route('projects.add.local'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('dialog/Index')
            ->where('dialog.title', __('projects.add_project_dialog.title'))
            ->where('body.path', 'components/setups/LocalProjectStep')
            ->where('layout.title', LinkCommandData::title())
            ->where('layout.back.href', route('projects.add.folder').'?back=1')
            ->where('linkCommand.command', str_contains(?, '/projects/link/'))
            ->where('linkCommand.isLinked', false)
            ->where('nextHref', route('projects.add.connected', $project->id)));
    }
}
