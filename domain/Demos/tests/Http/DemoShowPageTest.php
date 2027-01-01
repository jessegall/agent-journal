<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Http;

use Domain\Demos\Enums\DemoState;
use Domain\Demos\Http\Pages\DemoShowPage;
use Domain\Demos\Tests\Support\DeniesProjectUse;
use Domain\Demos\Tests\Support\OpensDemos;
use Domain\Projects\Models\Project;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DemoShowPage::class)]
final class DemoShowPageTest extends EngineTestCase
{
    use OpensDemos;

    public function test_a_manager_stops_and_deletes_it(): void
    {
        $this->withExceptionHandling();

        $demo = $this->runningDemo();

        $this->get("/demos/{$demo->slug}")->assertInertia(fn (AssertableInertia $page) => $page->component('demos/Show')
            ->where('demo.state', DemoState::Idle->value)
            ->where('canManage', true));

        $this->post("/demos/{$demo->slug}/stop")->assertRedirect();

        $this->assertSame(DemoState::Stopped, $this->kept($demo)->state);

        $this->delete("/demos/{$demo->slug}")->assertRedirect(route('projects.show', $demo->projectId));
        $this->get("/demos/{$demo->slug}")->assertNotFound();
    }

    public function test_who_may_not_work_in_the_project_gets_the_missing_page(): void
    {
        $this->withExceptionHandling();

        $demo = $this->runningDemo();

        Gate::policy(Project::class, DeniesProjectUse::class);

        $this->get("/demos/{$demo->slug}")->assertNotFound();
        $this->post("/demos/{$demo->slug}/stop")->assertNotFound();
        $this->delete("/demos/{$demo->slug}")->assertNotFound();
    }
}
