<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Http\Pages\ChatListedProcessPage;
use Domain\Chat\Http\Pages\ChatProcessesPage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(ChatListedProcessPage::class)]
final class ChatListedProcessPageTest extends EngineTestCase
{
    use SeedsAccounts;
    use StartsBackgroundProcesses;

    public function test_an_open_process_leads_back_to_the_list(): void
    {
        $agent = $this->agentOn($this->codexAccount('Agents'));
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$this->actor(), $agent])->id;
        $processId = $this->backgroundProcessOf($agent, $chatId, 'own', 'make');

        $this->get(route('chats.processes.show', [$chatId, $processId]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('panel.openKey', ChildScreen::of(ChatProcessesPage::class)->key)
                ->where('panel.backHref', route('chats.processes', $chatId))
                ->where('process.card.command', 'make')
                ->etc());
    }
}
