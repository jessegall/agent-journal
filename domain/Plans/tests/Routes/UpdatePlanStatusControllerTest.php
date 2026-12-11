<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Http\Controllers\UpdatePlanStatusController;
use Domain\Plans\Models\Plan;
use Domain\Plans\PlansStore;

#[Tests(UpdatePlanStatusController::class)]
final class UpdatePlanStatusControllerTest extends EngineTestCase
{
    public function test_a_post_starts_the_plan_and_goes_back(): void
    {
        $plan = $this->domain(PlansStore::class)->create($this->actor(), new CreatePlanData('Ship it', 'Release 6.'));

        $response = $this->from("/plans/{$plan->id}")->post("/plans/{$plan->id}/status", ['status' => 'started']);

        $started = Plan::query()->findOrFail($plan->id)->asResource();
        $response->assertRedirect("/plans/{$plan->id}")->assertInertiaFlash('notice', $started->statusNotice());
        $this->assertDatabaseHas('plans', ['id' => $plan->id, 'status' => 'started']);
    }

    public function test_an_unknown_status_comes_back_with_errors(): void
    {
        $plan = $this->domain(PlansStore::class)->create($this->actor(), new CreatePlanData('Ship it', 'Release 6.'));
        $this->withExceptionHandling();

        $this->from("/plans/{$plan->id}")->post("/plans/{$plan->id}/status", ['status' => 'paused'])
            ->assertSessionHasErrors('status');
    }
}
