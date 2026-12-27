<?php

declare(strict_types=1);

namespace Tests\Http\Help;

use App\Http\Pages\Help\HelpToolPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The page of one tool, also of one that is gone.
 */
#[TestSubject(HelpToolPage::class)]
final class HelpToolPageTest extends EngineTestCase
{
    public function test_a_tool_has_a_page_with_its_fields(): void
    {
        $this->actor();

        $this->get('/help/tools/tasks_create')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('tool.name', 'tasks_create')
            ->where('missingTool', null)
            ->where('mainComponent.path', 'pages/help/HelpTool')
            ->where('tool.fields.0.name', 'title'));
    }

    public function test_the_page_of_a_tool_that_is_gone_names_those_closest_to_it(): void
    {
        $this->actor();

        $this->get('/help/tools/tasks_make')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('tool', null)
            ->where('missingTool.name', 'tasks_make')
            ->where('mainComponent.path', 'pages/help/MissingTool')
            ->has('missingTool.similar', 3));
    }
}
