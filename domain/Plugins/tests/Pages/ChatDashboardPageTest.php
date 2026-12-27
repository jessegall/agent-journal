<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Pages;

use Domain\Plugins\Commands\MakeDashboard\MakeDashboardCommand;
use Domain\Plugins\Http\Pages\ChatDashboardPage;
use Domain\Plugins\Tests\Support\SeedsDashboards;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(ChatDashboardPage::class)]
final class ChatDashboardPageTest extends PluginPageTestCase
{
    use SeedsDashboards;

    public function test_it_opens_beside_the_chat_under_a_header_of_its_own(): void
    {
        $choice = $this->choiceWithDashboard();
        $inbox = $this->chatInProjectOf($choice);

        $this->commandPrints('Overview');
        $this->dispatch(new MakeDashboardCommand($choice->pluginId, $choice->id));

        $address = route('chats.plugins.show', [$inbox->id, $choice->pluginId]);

        $wideHref = route('plugins.dashboards.show', [
            'project' => $choice->projectId,
            'plugin' => $choice->pluginId,
            'page' => 'overview',
        ]);

        $this->get("{$address}?page=overview")->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('chat/Chat')
            ->where('panel.hasCustomHeader', true)
            ->where('panel.closeHref', route('chats.show', $inbox->id))
            ->where('dashboard.title', 'Overview')
            ->where('dashboard.href', $address)
            ->where('dashboard.wideHref', $wideHref)
            ->has('dashboard.tabs', 1)
            ->where('dashboard.tabs.0.href', $address)
            ->where('dashboard.tabs.0.isOpen', true)
            ->etc());
    }

    public function test_the_chat_opens_alone_when_its_agents_work_elsewhere(): void
    {
        $this->withExceptionHandling();

        $choice = $this->choiceWithDashboard();
        $inbox = $this->inboxWith($this->owner, $this->newActor());

        $this->get(route('chats.plugins.show', [$inbox->id, $choice->pluginId]))
            ->assertRedirect(route('chats.show', $inbox->id));
    }

    public function test_it_opens_for_nobody_who_may_not_see(): void
    {
        $this->withExceptionHandling();

        $choice = $this->choiceWithDashboard();
        $inbox = $this->chatInProjectOf($choice);

        $this->signIn($this->newActor());

        $this->get(route('chats.plugins.show', [$inbox->id, $choice->pluginId]))
            ->assertRedirect(route('chats.show', $inbox->id));

        $this->get(route('chats.show', $inbox->id))->assertNotFound();
    }
}
