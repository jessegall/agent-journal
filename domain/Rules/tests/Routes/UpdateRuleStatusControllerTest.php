<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Http\Controllers\UpdateRuleStatusController;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resources\RuleResource;
use Domain\Rules\RulesStore;

#[Tests(UpdateRuleStatusController::class)]
final class UpdateRuleStatusControllerTest extends EngineTestCase
{
    public function test_a_post_approves_the_rule_and_goes_back(): void
    {
        $rule = $this->rule();

        $response = $this->from("/rules/{$rule->id}")->post("/rules/{$rule->id}/status", ['status' => 'active']);

        $approved = Rule::query()->findOrFail($rule->id)->asResource();
        $response->assertRedirect("/rules/{$rule->id}")->assertInertiaFlash('notice', $approved->statusNotice());
        $this->assertDatabaseHas('rules', ['id' => $rule->id, 'status' => 'active']);
    }

    private function rule(): RuleResource
    {
        return $this->domain(RulesStore::class)->create($this->actor(), new CreateRuleData('Run the checker first.'));
    }
}
