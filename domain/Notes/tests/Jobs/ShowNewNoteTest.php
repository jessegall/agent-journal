<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Jobs;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Notes\Jobs\ShowNewNote;
use Domain\Notes\Tests\Support\SeedsNotes;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Proves that an agent's new note appears in its chat.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
#[TestSubject(ShowNewNote::class)]
final class ShowNewNoteTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsNotes;
    use SeedsToolCalls;

    public function test_a_note_an_agent_saves_shows_as_a_card_in_its_chat(): void
    {
        $user = $this->actor();
        $agent = $this->newActor();
        $chatId = $this->openInbox('Talk', [$user, $agent])->id;
        $project = $this->project();

        $this->enterChatRun($this->startChatRun($agent, $chatId));

        $note = $this->asActor(
            $agent,
            fn () => $this->note($project->id, text: "203.0.113.7. Sign in as `deploy`.\n\nOnly for tests."),
        );

        $panelAddress = route('chats.notes.show', [$chatId, $note->id], absolute: false);

        $this->get(route('chats.show', $chatId))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('entries.items', 1)
            ->where('entries.items.0.card.label', __('notes.card.label', ['number' => $note->number]))
            ->where('entries.items.0.card.title', 'Test server')
            ->where('entries.items.0.card.badge.label', 'Webshop')
            ->where('entries.items.0.card.start', '203.0.113.7. Sign in as deploy. Only for tests.')
            ->where('entries.items.0.card.href', $panelAddress));
    }
}
