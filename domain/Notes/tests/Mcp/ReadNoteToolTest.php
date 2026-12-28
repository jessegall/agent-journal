<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Mcp;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Mcp\JournalServer;
use Domain\Chat\ChatDomain;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Notes\Mcp\Tools\ReadNoteTool;
use Domain\Notes\Tests\Support\SeedsNotes;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ChatDomain::class)]
#[TestSubject(ReadNoteTool::class)]
final class ReadNoteToolTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsNotes;
    use SeedsToolCalls;

    public function test_an_agent_reads_the_whole_note_and_its_chat_shows_one_line_that_opens_it(): void
    {
        $user = $this->actor();
        $agent = $this->newActor();
        $chatId = $this->openInbox('Talk', [$user, $agent])->id;
        $note = $this->note($this->project()->id, text: "203.0.113.7\n\nThe shop runs in /srv/shop.");

        $this->enterChatRun($this->startChatRun($agent, $chatId));

        $this->asActor($agent, function () use ($note): void {
            foreach (range(1, 2) as $_) {
                JournalServer::tool(ReadNoteTool::class, ['note' => $note->id])->assertSee('The shop runs in');
            }
        });

        $this->get(route('chats.show', $chatId))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('entries.items', 1)
            ->where('entries.items.0.text', __('notes.mark.read'))
            ->where('entries.items.0.details.0.value', 'Test server')
            ->where('entries.items.0.isInline', true)
            ->where('entries.items.0.href', route('chats.notes.show', [
                'inbox' => $chatId,
                'record' => $note->id,
            ], absolute: false)));
    }
}
