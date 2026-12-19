<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Http\Pages\Setups\LocalProjectSetupPage;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsLinks;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;

#[PageTest(LocalProjectSetupPage::class)]
final class LocalProjectSetupPageTest extends EngineTestCase
{
    use SeedsLinks;

    public function test_the_step_shows_as_designed(): void
    {
        $this->actor();

        $this->post('/setup/local', ['next' => '/setup/local']);

        $this->get('/setup/local')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/LocalProject')
            ->where('header.stage', 2)
            ->where('linkCommand.command', str_contains(?, '/projects/link/'))
            ->has('linkCommand.expiresAt')
            ->missing('linkCommand.notice')
            ->where('linkCommand.isLinked', false));
    }

    public function test_the_step_moves_on_once_the_folder_is_linked(): void
    {
        $this->actor();

        $project = $this->setupProject();

        $this->sendReport($project, $this->linkOf($project)->oneTimeCode()->get());

        $this->get('/setup/local')->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('linkCommand.command')
            ->missing('linkCommand.notice')
            ->where('linkCommand.isLinked', true));
    }

    public function test_an_update_reads_the_project_and_its_link_once(): void
    {
        $this->actor();

        $this->setupProject();

        $this->get('/setup/local')->assertInertia(static function (AssertableInertia $page): void {
            DB::enableQueryLog();

            $page->reloadOnly('linkCommand', static fn (AssertableInertia $reload) => $reload->has('linkCommand.command'));
        });

        $queries = array_column(DB::getQueryLog(), 'query');

        foreach (['projects', 'project_links'] as $table) {
            $reads = array_filter($queries, static fn (string $query): bool => str_contains($query, "from \"{$table}\""));

            $this->assertCount(1, $reads, implode("\n", $reads));
        }
    }

    public function test_a_command_that_ran_out_offers_a_new_one_instead_of_an_empty_command(): void
    {
        $this->actor();

        $project = $this->setupProject();

        $this->travel(11)->minutes();

        $this->get('/setup/local')->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('linkCommand.command')
            ->missing('linkCommand.expiresAt')
            ->where('linkCommand.notice.title', __('projects.pages.setups.local.ended_title'))
            ->where('linkCommand.notice.actions.0.href', route('projects.link', $project->id))
            ->where('linkCommand.isLinked', false));
    }

    /**
     * The project the setup's command way made.
     */
    private function setupProject(): Project
    {
        $this->post('/setup/local', ['next' => '/setup/local']);

        return Project::query()->firstOrFail();
    }
}
