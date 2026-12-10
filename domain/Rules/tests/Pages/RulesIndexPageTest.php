<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Http\Pages\RulesIndexPage;
use Domain\Rules\Resources\RuleResource;
use Domain\Rules\RulesDomain;
use Inertia\Testing\AssertableInertia;

#[Tests(RulesIndexPage::class)]
final class RulesIndexPageTest extends EngineTestCase
{
    public function test_the_rules_show_newest_number_first(): void
    {
        $this->rule();
        $newest = $this->rule();

        $this->get('/rules')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('rules/Index')
            ->where('frame.title', 'Rules')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    private function rule(): RuleResource
    {
        return $this->domain(RulesDomain::class)->create($this->actor(), new CreateRuleData('Write plain English.'));
    }
}
