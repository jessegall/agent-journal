<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Pages;

use App\Engine\Records\RecordReference;
use Domain\Automation\Enums\ExampleTab;
use Domain\Automation\Http\Pages\AutomationNewPage;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(AutomationNewPage::class)]
final class AutomationNewPageTest extends EngineTestCase
{
    use MakesAutomations;
    use MakesDrafts;
    use UsesAutomationTools;

    public function test_it_offers_the_chats_with_an_agent_and_the_ten_examples(): void
    {
        [, $home] = $this->workingHome();

        $this->domain(InboxesApi::class)->create('No agent here', $this->actor());

        $this->get('/automations/new')->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('automation/Index')
            ->has('start.places', 1)
            ->where('start.places.0.place', RecordReference::to(Inbox::class, $home)->toText())
            ->has('start.places.0.mark.markUrl')
            ->has('start.tabs', count(ExampleTab::cases()))
            ->has('start.examples', 10)
            ->where('start.examples.0.name', 'New errors to tasks')
            ->where('start.examples.0.service', 'Sentry')
            ->where('start.examples.0.whenIcon', 'clock')
            ->where('start.examples.3.action', __('delegation.automation.start'))
            ->where('start.examples.3.tabs', ['code', 'tasks'])
            ->where('detail.component.path', 'components/start/StartLanding'));
    }

    public function test_the_start_stands_beside_the_list_and_fills_the_page_while_there_is_no_automation(): void
    {
        [, $home] = $this->workingHome();

        $this->get('/automations')->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('results.isBlank', true)
            ->has('landing.start.examples', 10)
            ->where('frame.actions.primary.href', route('automations.new')));

        $this->draftIn(RecordReference::to(Inbox::class, $home)->toText());

        $this->get('/automations')->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('results.isBlank', false)
            ->has('landing.start.examples', 10));
    }
}
