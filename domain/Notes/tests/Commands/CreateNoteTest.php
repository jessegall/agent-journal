<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Commands;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Notes\Commands\CreateNote\CreateNoteCommand;
use Domain\Notes\Data\CreateNoteData;
use Domain\Notes\Exceptions\NoteRefused;
use Domain\Notes\Tests\Support\SeedsNotes;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CreateNoteCommand::class)]
final class CreateNoteTest extends EngineTestCase
{
    use SeedsNotes;
    use SeedsToolCalls;

    public function test_a_note_gets_the_next_number_in_the_project_its_writer_names(): void
    {
        $user = $this->actor();
        $project = $this->project();

        $first = $this->note($project->id);
        $second = $this->note($project->id, 'Release days', 'Tuesday and Thursday');

        $this->assertSame($first->number + 1, $second->number);
        $this->assertSame($user->actorId(), $second->actorId);
        $this->assertSame($project->id, $second->projectId->get());
        $this->assertTrue($second->changedByActorId->isEmpty());
    }

    public function test_a_note_without_a_named_project_is_of_the_one_its_writer_works_in(): void
    {
        $this->actor();

        $project = $this->project();

        $this->workIn(new Some($project->id));

        $note = $this->dispatch(new CreateNoteCommand(CreateNoteData::new('Test server', '203.0.113.7')));

        $this->assertSame($project->id, $note->projectId->get());
    }

    public function test_a_note_needs_a_project_that_exists(): void
    {
        $this->actor();

        $this->workIn(new None());

        $this->assertThrows(
            fn () => $this->dispatch(new CreateNoteCommand(CreateNoteData::new('Test server', '203.0.113.7'))),
            NoteRefused::class,
            __('notes.refused.without_project'),
        );

        $this->assertThrows(
            fn () => $this->note('01JABCDEFGHJKMNPQRSTVWXYZ0'),
            NoteRefused::class,
            __('notes.refused.project_gone'),
        );
    }

    public function test_a_note_an_agent_saves_shows_as_a_card_in_its_chat(): void
    {
        $user = $this->actor();
        $agent = $this->newActor();
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user, $agent])->id;
        $project = $this->project();

        $this->enterChatRun($this->startChatRun($agent, $chatId));

        $note = $this->asActor(
            $agent,
            fn () => $this->note($project->id, text: "203.0.113.7. Sign in as `deploy`.\n\nOnly for tests."),
        );

        $this->get(route('chats.show', $chatId))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('entries.items', 1)
            ->where('entries.items.0.card.label', __('notes.card.label', ['number' => $note->number]))
            ->where('entries.items.0.card.title', 'Test server')
            ->where('entries.items.0.card.badge.label', 'Webshop')
            ->where('entries.items.0.card.start', '203.0.113.7. Sign in as deploy. Only for tests.')
            ->where('entries.items.0.card.href', route('notes.show', $note->id)));
    }
}
