<?php

declare(strict_types=1);

namespace Tests\Records;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\Contracts\LinkWriter;
use App\Engine\Records\Exceptions\LinkRefused;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Notes\Commands\CreateNote\CreateNoteCommand;
use Domain\Notes\Data\CreateNoteData;
use Domain\Notes\Models\Note;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Policies\TerminalChatPolicy;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TerminalChatPolicy::class)]
final class TerminalChatLinksTest extends EngineTestCase
{
    use SeedsAccounts;
    use StartsTerminalChats;

    public function test_the_agent_in_a_terminal_links_its_note_to_its_chat(): void
    {
        $chat = $this->chat();
        $agent = $this->app->make(ActorResolver::class)->actorOf($chat->agent_actor_id);
        $note = $this->asActor($agent, fn (): RecordReference => $this->note());
        $target = RecordReference::to(TerminalChat::class, $chat->id);

        $this->asActor($agent, fn () => $this->app->make(LinkWriter::class)->link($note, $target));

        $this->assertEquals([$target], $this->app->make(LinkReader::class)->subjectsOf($note));
    }

    public function test_an_agent_that_does_not_see_the_chat_is_refused(): void
    {
        $chat = $this->chat();
        $this->actor();
        $stranger = $this->agentActor();
        $note = $this->asActor($stranger, fn (): RecordReference => $this->note());
        $target = RecordReference::to(TerminalChat::class, $chat->id);
        $links = $this->app->make(LinkWriter::class);

        $this->assertThrows(fn () => $this->asActor($stranger, fn () => $links->link($note, $target)), LinkRefused::class);
        $this->assertSame([], $this->app->make(LinkReader::class)->subjectsOf($note));
    }

    /**
     * The chat of a new terminal.
     */
    private function chat(): TerminalChat
    {
        return TerminalChat::query()->forRun($this->startedChat()->id)->sole();
    }

    /**
     * A new note of whoever acts.
     */
    private function note(): RecordReference
    {
        $data = CreateNoteData::new('Test server', '203.0.113.7', ProjectRecords::NO_PROJECT);
        $note = $this->dispatch(new CreateNoteCommand($data));

        return RecordReference::to(Note::class, $note->id);
    }
}
