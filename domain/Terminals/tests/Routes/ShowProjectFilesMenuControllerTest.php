<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use Domain\Projects\Models\Project;
use Domain\Terminals\Http\Controllers\ShowProjectFilesMenuController;
use Domain\Terminals\Tests\Concerns\LinksFolders;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowProjectFilesMenuController::class)]
final class ShowProjectFilesMenuControllerTest extends EngineTestCase
{
    use LinksFolders;

    private const string FILES = '/terminal/menus/v1/project-files';

    public function test_the_tab_shows_the_folder_the_copy_in_the_journal_and_the_projects_page(): void
    {
        $key = $this->linkedFolderKey($this->actor());
        $project = Project::query()->firstOrFail();

        $screen = $this->withToken($key)->getJson(self::FILES)->assertOk();
        $connection = array_column($screen->json('sections.2.items'), 'line', 'key');
        $actions = array_column($screen->json('sections.3.items'), 'onSelect', 'key');

        $this->assertSame('project-files', $screen->json('sections.1.openKey'));
        $this->assertSame('/Users/someone/journal', $connection['folder']);
        $this->assertSame(__('projects.resource.no_copy'), $connection['copy']);
        $this->assertSame(['send', 'get', 'page'], array_keys($actions));
        $this->assertSame(route('projects.show', $project->id), $actions['page']['values']['address']);
    }

    public function test_the_files_shown_on_their_own_offer_no_other_tab(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $sections = $this->withToken($key)->getJson(self::FILES.'?alone=yes')->assertOk()->json('sections');

        $this->assertNotContains('tabs', array_column($sections, 'type'));
        $this->assertSame(['send', 'get', 'page'], array_column($sections[2]['items'], 'key'));
    }

    public function test_a_request_looks_its_project_up_once(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        DB::enableQueryLog();

        $this->withToken($key)->getJson(self::FILES)->assertOk();

        $projectReads = array_filter(
            DB::getQueryLog(),
            static fn (array $query): bool => str_contains($query['query'], 'from "projects"'),
        );

        $this->assertCount(1, $projectReads);
    }

    public function test_a_key_no_folder_holds_is_refused(): void
    {
        $this->withExceptionHandling();

        $this->withToken(str_repeat('0', 64))->getJson(self::FILES)->assertUnauthorized();
    }
}
