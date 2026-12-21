<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Http\Pages\ChatPlanPage;
use Domain\Plans\Models\Plan;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(ChatPlanPage::class)]
final class ChatPlanPageTest extends EngineTestCase
{
    public function test_the_docked_plan_reads_in_the_panel_under_its_tab(): void
    {
        [$chatId, $recordId] = $this->dockedChat();

        $uri = route('chats.plans.show', [
            'inbox' => $chatId,
            'record' => $recordId,
        ]);

        $this->get($uri)
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('layout.panel.openKey', ChildScreen::of(ChatPlanPage::class)->key)
                ->has('record.title')
                ->has('phases'));
    }

    public function test_a_plan_that_does_not_exist_opens_the_chat_alone(): void
    {
        [$chatId] = $this->dockedChat();

        $this->withExceptionHandling()
            ->get(route('chats.plans.show', [
                'inbox' => $chatId,
                'record' => $chatId,
            ]))
            ->assertRedirect(route('chats.show', $chatId));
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
