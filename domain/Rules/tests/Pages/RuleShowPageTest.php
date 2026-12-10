<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Http\Pages\RuleShowPage;
use Domain\Rules\Resources\RuleResource;
use Domain\Rules\RulesDomain;
use Inertia\Testing\AssertableInertia;

#[Tests(RuleShowPage::class)]
final class RuleShowPageTest extends EngineTestCase
{
    public function test_the_rule_shows_beside_the_list(): void
    {
        $rule = $this->rule();

        $this->get("/rules/{$rule->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('rules/Index')
            ->where('selectedKey', $rule->id)
            ->where('target.text', 'Write plain English.'));
    }

    public function test_an_unknown_rule_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/rules/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    private function rule(): RuleResource
    {
        return $this->domain(RulesDomain::class)->create($this->actor(), new CreateRuleData('Write plain English.'));
    }
}
