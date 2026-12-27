<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Pages;

use App\Engine\Records\RecordReference;
use Domain\Automation\Enums\ExampleTab;
use Domain\Automation\Http\Pages\AutomationNewPage;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(AutomationNewPage::class)]
final class AutomationNewPageTest extends EngineTestCase
{
    use MakesAutomations;
    use MakesDrafts;
    use SeedsInbox;
    use UsesAutomationTools;

    public function test_it_offers_the_chats_with_an_agent_and_the_examples(): void
    {
        [, $home, $user] = $this->workingHome();

        $this->openInbox('No agent here', $user);

        $this->get('/automations/new')->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('automation/Index')
            ->has('start.places', 1)
            ->where('start.places.0.place', RecordReference::to(Inbox::class, $home)->toText())
            ->has('start.places.0.mark.markUrl')
            ->has('start.tabs', count(ExampleTab::cases()))
            ->has('start.examples')
            ->where('start.examples.0.name', 'New errors to tasks')
            ->where('start.examples.0.service', 'Sentry')
            ->where('start.examples.0.whenIcon', 'clock')
            ->where('detail.component.path', 'components/start/StartLanding'));
    }

    public function test_the_start_stands_beside_the_list_and_fills_the_page_while_there_is_no_automation(): void
    {
        [, $home] = $this->workingHome();

        $this->get('/automations')->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('results.isBlank', true)
            ->has('landing.start.examples')
            ->where('frame.actions.primary.href', route('automations.new')));

        $this->draftIn(RecordReference::to(Inbox::class, $home)->toText());

        $this->get('/automations')->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('results.isBlank', false)
            ->has('landing.start.examples'));
    }
}
