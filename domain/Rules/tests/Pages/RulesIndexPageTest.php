<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Pages;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Domain\Rules\Commands\UpdateRule\UpdateRuleCommand;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Data\UpdateRuleData;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Http\Pages\RulesIndexPage;
use Domain\Rules\Resources\RuleResource;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(RulesIndexPage::class)]
final class RulesIndexPageTest extends EngineTestCase
{
    public function test_the_rules_show_newest_number_first(): void
    {
        $this->rule();

        $newest = $this->rule();

        $this->get('/rules')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Rules')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    public function test_the_page_offers_a_new_rule_action(): void
    {
        $this->actor();

        $this->get('/rules')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.actions.primary.label', __('rules.actions.label'))
            ->where('landing.ways.0.line', __('rules.landing.way_line'))
            ->where('frame.actions.primary.dialog.key', DialogReferenceData::to(CreateRuleCommand::class)->key));
    }

    public function test_the_page_sends_its_creation_form(): void
    {
        $this->actor();

        $this->get('/rules')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.forms.0.dialog.key', DialogReferenceData::to(CreateRuleCommand::class)->key)
            ->where('frame.forms.0.title', __('rules.creation_forms.title'))
            ->where('frame.forms.0.url', ReaderActionAddress::withoutRecord(CreateRuleCommand::class))
            ->where('frame.forms.0.fields.0.name', 'text'));
    }

    private function rule(): RuleResource
    {
        $this->actor();

        return $this->dispatch(new CreateRuleCommand(CreateRuleData::new(text: 'Write plain English.')));
    }

    public function test_the_proposed_rules_stand_above_the_active_and_the_refused_ones(): void
    {
        $refused = $this->rule();
        $active = $this->rule();
        $proposed = $this->rule();

        $this->dispatch(new UpdateRuleCommand($refused->id, UpdateRuleData::fromRuleStatus(RuleStatus::Refused)));
        $this->dispatch(new UpdateRuleCommand($active->id, UpdateRuleData::fromRuleStatus(RuleStatus::Active)));

        $this->get('/rules')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.key', $proposed->id)
            ->where('results.items.1.key', $active->id)
            ->where('results.items.2.key', $refused->id)
            ->where('results.sections.2.key', RuleStatus::Refused->value)
            ->where('results.sections.2.isFolded', true));
    }
}
