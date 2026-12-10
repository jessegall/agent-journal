<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Projects;

use App\Deprecated\Http\ListPage\ProjectItemLabel;
use App\Deprecated\Projects\Dtos\ProjectOwner;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A list row's line names its project only where the list may show more than one: never the project chosen, always
 * a global row.
 */
#[TestsMachinery(ProjectItemLabel::class)]
final class ProjectItemLabelTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_record_of_the_selected_project_names_no_project(): void
    {
        $shop = $this->journal->owner()->createProject('Shop');
        $this->journal->selectProject('Shop');

        $line = $this->labels()->lineFor(ProjectOwner::forProject($shop->id), 'Open');

        $this->assertSame('Open', $line);
    }

    public function test_a_record_under_all_projects_is_led_by_its_project(): void
    {
        $shop = $this->journal->owner()->createProject('Shop');
        $this->journal->inAllProjects();

        $line = $this->labels()->lineFor(ProjectOwner::forProject($shop->id), 'Open');

        $this->assertStringStartsWith('Shop', $line);
        $this->assertStringEndsWith('Open', $line);
    }

    public function test_a_global_record_names_global_under_a_selected_project(): void
    {
        $this->journal->owner()->createProject('Shop');
        $this->journal->selectProject('Shop');

        $line = $this->labels()->lineFor(ProjectOwner::global(), 'Open');

        $this->assertStringStartsWith('Global', $line);
    }

    public function test_an_empty_line_of_the_selected_project_stays_empty(): void
    {
        $shop = $this->journal->owner()->createProject('Shop');
        $this->journal->selectProject('Shop');

        $this->assertSame('', $this->labels()->lineFor(ProjectOwner::forProject($shop->id), ''));
    }

    private function labels(): ProjectItemLabel
    {
        return $this->app->make(ProjectItemLabel::class);
    }
}
