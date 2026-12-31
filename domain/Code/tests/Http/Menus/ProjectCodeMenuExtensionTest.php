<?php

declare(strict_types=1);

namespace Domain\Code\Tests\Http\Menus;

use Domain\Code\Http\Menus\ProjectCodeMenuExtension;
use Domain\Projects\Tests\Support\SeedsProjects;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\OpensRecordMenus;

#[TestSubject(ProjectCodeMenuExtension::class)]
final class ProjectCodeMenuExtensionTest extends EngineTestCase
{
    use OpensRecordMenus;
    use SeedsProjects;

    public function test_the_page_of_a_project_leads_to_its_code(): void
    {
        $project = $this->project();

        $menu = $this->menuOn($this->get("/projects/{$project->id}"));
        $addresses = data_get($menu, 'groups.*.items.*.action.page.href');

        $this->assertContains(route('code.project', $project->id), $addresses);
        $this->assertContains(true, data_get($menu, 'groups.*.items.*.action.page.isIconWhenNarrow'));
    }
}
