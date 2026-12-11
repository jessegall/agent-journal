<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Http\Controllers\DeleteRuleController;
use Domain\Rules\Resources\RuleResource;
use Domain\Rules\RulesStore;

#[Tests(DeleteRuleController::class)]
final class DeleteRuleControllerTest extends EngineTestCase
{
    public function test_a_post_removes_the_rule_and_goes_to_the_list(): void
    {
        $rule = $this->rule();

        $response = $this->post("/rules/{$rule->id}/remove");

        $response->assertRedirect('/rules')->assertInertiaFlash('notice', $rule->removedNotice());
        $this->assertDatabaseMissing('rules', ['id' => $rule->id]);
    }

    private function rule(): RuleResource
    {
        return $this->domain(RulesStore::class)->create($this->actor(), new CreateRuleData('Run the checker first.'));
    }
}
