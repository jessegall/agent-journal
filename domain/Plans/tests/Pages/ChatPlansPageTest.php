<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Http\Pages\ChatPlansPage;
use Domain\Plans\Models\Plan;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(ChatPlansPage::class)]
final class ChatPlansPageTest extends EngineTestCase
{
    public function test_the_tab_lists_the_docked_plans_each_opening_in_the_panel(): void
    {
        [$chatId, $recordId] = $this->dockedChat();

        $panelAddress = route('chats.plans.show', [
            'inbox' => $chatId,
            'record' => $recordId,
        ]);

        $this->get(route('chats.plans', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.panel.openKey', ChildScreen::of(ChatPlansPage::class)->key)
            ->has('items', 1)
            ->where('items.0.href', $panelAddress)
            ->where('dock.items.0.card.href', $panelAddress)
            ->where('dock.items.0.card.contextMenu', null));
    }

    public function test_the_tab_is_empty_for_a_chat_without_docked_plans(): void
    {
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$this->actor()])->id;

        $this->get(route('chats.plans', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items', 0));
    }

    /**
     * A chat of the signed-in user with a plan docked in it; gives the chat's id and the id of its record.
     *
     * @return array{string, string}
     */
    private function dockedChat(): array
    {
        $user = $this->actor();
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user])->id;

        $plan = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Roadmap', brief: 'All of it.')));

        $this->domain(ChatApi::class)->dock($chatId, RecordReference::to(Plan::class, $plan->id));

        return [$chatId, $plan->id];
    }
}
