<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Http\Pages\RuleShowPage;
use Domain\Rules\Resources\RuleResource;
use Inertia\Testing\AssertableInertia;

#[PageTest(RuleShowPage::class)]
final class RuleShowPageTest extends EngineTestCase
{
    public function test_the_rule_shows_beside_the_list(): void
    {
        $rule = $this->rule();

        $this->get("/rules/{$rule->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $rule->id)
            ->where('frame.slotComponent.path', 'components/reader/RecordReader')
            ->where('reader.meta', __('rules.from_rule.with_meta', ['number' => $rule->number]))
            ->where('reader.title', 'Write plain English.')
            ->missing('reader.state')
            ->where('reader.menu.groups.0.items.0.label', 'Approve')
            ->where('reader.menu.groups.0.items.1.label', 'Deny')
            ->whereNot('reader.menu.groups.0.items.1.action.page.confirm', null)
            ->where('reader.menu.groups.3.items.0.label', 'Delete'));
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

        return $this->dispatch(new CreateRuleCommand(CreateRuleData::new(text: 'Write plain English.')));
    }
}
