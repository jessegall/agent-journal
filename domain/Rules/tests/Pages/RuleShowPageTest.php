<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Http\Pages\RuleShowPage;
use Domain\Rules\Resources\RuleResource;
use Domain\Rules\RulesApi;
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
            ->where('frame.slotComponent.path', 'components/reader/RecordReader')
            ->where('reader.meta', "Rule {$rule->number}")
            ->where('reader.title', 'Write plain English.')
            ->where('reader.state.label', 'Proposed')
            ->where('reader.primaryActions.0.label', 'Approve')
            ->where('reader.secondaryActions.1.label', 'Deny')
            ->whereNot('reader.secondaryActions.1.confirm', null)
            ->where('reader.secondaryActions.2.label', 'Delete'));
    }

    public function test_an_unknown_rule_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/rules/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    private function rule(): RuleResource
    {
        $this->actor();

        return $this->domain(RulesApi::class)->create(CreateRuleData::from(['text' => 'Write plain English.']));
    }
}
