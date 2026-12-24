<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Listeners;

use App\Engine\Records\RecordReference;
use Domain\Automation\Commands\DeleteAutomationDraft\DeleteAutomationDraftCommand;
use Domain\Automation\Http\AutomationDraftCard;
use Domain\Automation\Listeners\CloseCardOfDraft;
use Domain\Automation\Listeners\OfferDraftInChat;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\Models\Inbox;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(OfferDraftInChat::class)]
#[CoversClass(CloseCardOfDraft::class)]
#[CoversClass(AutomationDraftCard::class)]
final class OfferDraftInChatTest extends EngineTestCase
{
    use MakesDrafts;
    use UsesAutomationTools;

    public function test_a_complete_draft_of_an_agent_offers_to_turn_it_on_and_goes_with_the_draft(): void
    {
        [$agent, $home] = $this->workingHome();

        $draft = $this->asActor($agent, fn () => $this->draftIn(self::chat($home)));

        $this->assertSame(0, DockItem::query()->openIn($home)->count());

        $this->asActor($agent, fn () => $this->changed($draft, self::completeFields()));

        $this->get(route('chats.show', $home))->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('dock.items', 1)
            ->where('dock.items.0.card.title', __('automation.draft.turn_it_on'))
            ->where('dock.items.0.card.line', 'Good morning')
            ->where('dock.items.0.card.actions.0.label', __('automation.run.now'))
            ->where('dock.items.0.card.actions.1.label', __('automation.chat.turn_on')));

        $this->dispatch(new DeleteAutomationDraftCommand($draft->id));

        $this->assertSame(0, DockItem::query()->openIn($home)->count());
    }

    public function test_a_draft_no_agent_touched_has_no_card(): void
    {
        [, $home] = $this->workingHome();

        $this->draftIn(self::chat($home), self::completeFields());

        $this->assertSame(0, DockItem::query()->openIn($home)->count());
    }

    /**
     * The chat as a place.
     */
    private static function chat(string $inboxId): string
    {
        return RecordReference::to(Inbox::class, $inboxId)->toText();
    }
}
