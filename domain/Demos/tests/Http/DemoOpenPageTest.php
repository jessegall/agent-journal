<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Http;

use Domain\Demos\Commands\StopDemo\StopDemoCommand;
use Domain\Demos\Enums\DemoState;
use Domain\Demos\Http\Pages\DemoOpenPage;
use Domain\Demos\Tests\Support\DeniesProjectUse;
use Domain\Demos\Tests\Support\OpensDemos;
use Domain\Projects\Models\Project;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DemoOpenPage::class)]
final class DemoOpenPageTest extends EngineTestCase
{
    use OpensDemos;

    public function test_the_page_may_reach_only_the_demo_s_own_address(): void
    {
        $demo = $this->runningDemo();
        $door = $this->doorOf($demo);

        $response = $this->get("/demos/{$demo->slug}/open");
        $policy = (string) $response->headers->get('Content-Security-Policy');

        $response->assertInertia(fn (AssertableInertia $page) => $page->component('demos/Open')
            ->where('launch.state', DemoState::Idle->value)
            ->where('exchangeHref', "{$door}/_journal/open")
            ->where('canStart', true));

        $this->assertStringContainsString("form-action 'self' {$door}/_journal/open", $policy);
        $this->assertStringContainsString("{$door}/_journal/check", $policy);
        $this->assertSame('strict-origin-when-cross-origin', $response->headers->get('Referrer-Policy'));
    }

    public function test_a_demo_stopped_by_hand_is_not_woken(): void
    {
        $demo = $this->runningDemo();

        $this->dispatch(new StopDemoCommand($demo->id));

        $this->post("/demos/{$demo->slug}/wake");

        $this->get("/demos/{$demo->slug}/open")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('launch.state', DemoState::Stopped->value)
            ->where('launch.canWake', false));
    }

    public function test_who_may_not_work_in_the_project_gets_the_missing_page(): void
    {
        $this->withExceptionHandling();

        $demo = $this->runningDemo();

        Gate::policy(Project::class, DeniesProjectUse::class);

        $this->get("/demos/{$demo->slug}/open")->assertNotFound();

        $this->post("/demos/{$demo->slug}/wake")->assertNotFound();
        $this->post("/demos/{$demo->slug}/ticket")->assertNotFound();
        $this->post("/demos/{$demo->slug}/start")->assertNotFound();

        $this->get('/demos/unknown/open')->assertNotFound();
    }
}
