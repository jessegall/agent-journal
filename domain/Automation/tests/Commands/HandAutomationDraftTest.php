<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Commands;

use App\Engine\Records\RecordReference;
use Domain\Automation\Commands\HandAutomationDraft\HandAutomationDraftCommand;
use Domain\Automation\Data\HandAutomationDraftData;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(HandAutomationDraftCommand::class)]
final class HandAutomationDraftTest extends EngineTestCase
{
    use MakesDrafts;
    use UsesAutomationTools;

    public function test_the_agent_of_the_chat_is_told_of_the_draft_once_and_the_page_offers_it_no_more(): void
    {
        [$agent, $home] = $this->workingHome();

        $draft = $this->draftIn(self::chat($home));

        $this->assertAsk($draft, $home);

        Event::fake([AgentNoticeHeld::class]);

        $this->dispatch(self::handing($draft));

        $this->assertSame($agent->actorId(), $draft->refresh()->agent_actor_id->get());

        Event::assertDispatched(
            AgentNoticeHeld::class,
            static fn (AgentNoticeHeld $held): bool => $held->actorId === $agent->actorId(),
        );

        $this->get(route('automation_drafts.show', $draft->id))
            ->assertInertia(static fn (AssertableInertia $page) => $page->where('draft.ask', null));
    }

    public function test_a_chat_without_an_agent_neither_offers_nor_takes_it(): void
    {
        $empty = $this->domain(InboxesApi::class)->create('No agent here', $this->actor());
        $draft = $this->draftIn(self::chat($empty->id));

        $this->get(route('automation_drafts.show', $draft->id))
            ->assertInertia(static fn (AssertableInertia $page) => $page->where('draft.ask', null));

        $this->assertThrows(fn () => $this->dispatch(self::handing($draft)), AutomationRefused::class);
    }

    /**
     * The page offers to ask the agent of the chat.
     */
    private function assertAsk(AutomationDraft $draft, string $inboxId): void
    {
        $this->get(route('automation_drafts.show', $draft->id))->assertInertia(
            static fn (AssertableInertia $page) => $page
                ->where('draft.ask.inboxId', $inboxId)
                ->has('draft.ask.href'),
        );
    }

    /**
     * Leaves the draft to the agent of its chat.
     */
    private static function handing(AutomationDraft $draft): HandAutomationDraftCommand
    {
        $data = HandAutomationDraftData::from(['timezone' => 'Europe/London']);

        return new HandAutomationDraftCommand($draft->id, $data);
    }

    /**
     * The chat as a place.
     */
    private static function chat(string $inboxId): string
    {
        return RecordReference::to(Inbox::class, $inboxId)->toText();
    }
}
