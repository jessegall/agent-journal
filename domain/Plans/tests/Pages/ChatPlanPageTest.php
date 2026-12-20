<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Http\Pages\ChatPlanPage;
use Domain\Plans\Models\Plan;
use Inertia\Testing\AssertableInertia;

#[PageTest(ChatPlanPage::class)]
final class ChatPlanPageTest extends EngineTestCase
{
    public function test_the_docked_plan_reads_in_the_panel_under_its_tab(): void
    {
        [$chatId, $dockItemId] = $this->dockedChat();

        $uri = route('chats.plans.show', [
            'inbox' => $chatId,
            'dock' => $dockItemId,
        ]);

        $this->get($uri)
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('layout.panel.openKey', ChatPlanPage::key())
                ->has('record.title'));
    }

    public function test_a_card_of_another_chat_is_not_found(): void
    {
        [, $dockItemId] = $this->dockedChat();
        $secondChatId = $this->domain(InboxesApi::class)->create(label: 'Else', members: [$this->actor()])->id;

        $this->withExceptionHandling()
            ->get(route('chats.plans.show', [
                'inbox' => $secondChatId,
                'dock' => $dockItemId,
            ]))
            ->assertNotFound();
    }

    /**
     * A chat of the signed-in user with a plan docked in it; gives the chat's id and the docked card's id.
     *
     * @return array{string, string}
     */
    private function dockedChat(): array
    {
        $user = $this->actor();
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user])->id;

        $plan = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Roadmap', brief: 'All of it.')));

        $this->domain(ChatApi::class)->dock($chatId, RecordReference::to(Plan::class, $plan->id));

        $dockItemId = $this->get(route('chats.show', ['inbox' => $chatId]))->inertiaProps('dock.items.0.key');

        return [$chatId, $dockItemId];
    }
}
