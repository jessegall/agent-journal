<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Bus\Contracts\RequestKey;
use App\Models\Inboxes\Inbox;
use App\Web\Creation\SurfaceContexts;
use App\Web\Values\WindowState;
use App\Web\Values\WindowVisitState;
use Domain\Chat\Data\ChatWindowData;
use Domain\Chat\Http\Windows\ChatWindowBuilder;
use Domain\Chat\Tests\Fixtures\ChatFixtures;
use Domain\Chat\Tests\TestCase;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;

/**
 * The chat window reads one conversation per request: the chosen agent's, or the one a column's own reload names,
 * never every chat open beside it; a read never opens a chat, and offers to start one the viewer has none of yet.
 */
#[TestsMachinery(ChatWindowBuilder::class)]
final class OneConversationReadTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_visit_with_three_chats_beside_reads_the_chosen_conversation_alone(): void
    {
        $this->journal->owner();
        $this->pairChatsWith(['Agent 2', 'Agent 3', 'Agent 4', 'Agent 5']);
        $chosen = $this->journal->agentCalled('Agent 2')->id;
        $chats = Inbox::query()->unnamed()->count();

        $window = $this->windowFor([
            'agent' => $chosen,
            'beside' => array_map(
                fn (string $name) => $this->journal->agentCalled($name)->id,
                ['Agent 3', 'Agent 4', 'Agent 5'],
            ),
        ]);

        $this->assertSame(
            [$chosen, $chosen, $chats],
            [$window->selectedAgentId, $window->conversation->agentId, Inbox::query()->unnamed()->count()],
        );
    }

    public function test_a_columns_reload_reads_its_own_conversation_and_keeps_the_chosen_agent(): void
    {
        $this->journal->owner();
        $this->pairChatsWith(['Agent 2', 'Agent 3']);
        $chosen = $this->journal->agentCalled('Agent 2')->id;
        $column = $this->journal->agentCalled('Agent 3')->id;

        $window = $this->windowFor(['agent' => $chosen, 'read' => $column]);

        $this->assertSame([$chosen, $column], [$window->selectedAgentId, $window->conversation->agentId]);
    }

    public function test_a_visit_to_an_agent_with_no_chat_yet_opens_none_and_offers_to_start_it(): void
    {
        $this->journal->owner()->idleAgent('Agent 2', 'main-agent');
        $chosen = $this->journal->agentCalled('Agent 2')->id;

        $window = $this->windowFor(['agent' => $chosen]);

        $this->assertSame([$chosen, 0], [$window->startChatAgentId, Inbox::query()->unnamed()->count()]);
    }

    /**
     * @param  list<string>  $names
     */
    private function pairChatsWith(array $names): void
    {
        $chats = $this->journal->fixtures(ChatFixtures::class);

        foreach ($names as $name) {
            $this->journal->idleAgent($name, 'main-agent');
            $chats->pairChatBetween('Owner', $name);
        }

        $this->journal->actAs('Owner');
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function windowFor(array $query): ChatWindowData
    {
        $visit = Request::create('/');
        (new WindowVisitState(null, ['chat.conversation' => new WindowState($query, [])]))->attachTo($visit);
        $context = $this->app->make(SurfaceContexts::class)->forVisit($visit);

        return $this->app->make(RequestKey::class)->within(
            (string) Str::ulid(),
            fn () => $this->app->make(ChatWindowBuilder::class)->build($context)->props,
        );
    }
}
