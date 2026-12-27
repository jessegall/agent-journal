<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\Events\RecordTransferred;
use Domain\Books\Commands\CreateBook\CreateBookCommand;
use Domain\Books\Data\CreateBookData;
use Domain\Books\Enums\BookType;
use Domain\Books\Events\BookCreated;
use Domain\Books\Exceptions\BookRefused;
use Domain\Books\Models\Book;
use Domain\Books\Tests\Support\SeedsBooks;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Tests\Support\SeedsAgentProjects;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CreateBookCommand::class)]
final class CreateBookTest extends EngineTestCase
{
    use SeedsAgentProjects;
    use SeedsBooks;
    use SeedsInbox;

    public function test_a_book_starts_with_the_chapters_that_are_named(): void
    {
        $this->actor();

        $this->recordEvents();

        $this->assertSame([
            'Bookings' => [],
            'Workbench' => [],
        ], $this->contentsOf($this->book()));

        $this->assertRaised(BookCreated::class);
    }

    public function test_a_type_gives_the_chapters_when_none_are_named(): void
    {
        $this->actor();

        $created = $this->dispatch(new CreateBookCommand(CreateBookData::new('Shop', type: BookType::Research)));

        $chapters = $this->contentsOf(Book::query()->findOrFail($created->id));

        $this->assertSame(BookType::Research->chapterTitles(), array_keys($chapters));
    }

    public function test_an_empty_book_starts_with_one_planned_page_of_its_name(): void
    {
        $this->actor();

        $created = $this->dispatch(new CreateBookCommand(CreateBookData::new('Opening hours')));

        $this->assertSame(
            ['Opening hours' => ['Opening hours']],
            $this->contentsOf(Book::query()->findOrFail($created->id)),
        );

        $this->assertDatabaseHas('book_pages', [
            'title' => 'Opening hours',
            'status' => 'planned',
        ]);

        $this->assertDatabaseCount('book_page_revisions', 0);
    }

    public function test_a_project_that_does_not_exist_is_refused(): void
    {
        $this->actor();

        $this->expectException(BookRefused::class);

        $this->dispatch(new CreateBookCommand(CreateBookData::new('Shop', project: 'Nowhere')));
    }

    public function test_a_book_that_cannot_be_handed_to_its_writer_is_not_made(): void
    {
        $this->actor();

        $writerId = (string) Str::ulid();

        $this->assertThrows(
            fn () => $this->dispatch(new CreateBookCommand(CreateBookData::new('Shop', writer: $writerId))),
        );

        $this->assertDatabaseCount('books', 0);
    }

    public function test_a_book_written_by_another_goes_to_them(): void
    {
        $this->actor();

        $this->recordEvents();

        $writerId = $this->newActor()->actorId();
        $created = $this->dispatch(new CreateBookCommand(CreateBookData::new('Shop', writer: $writerId)));

        $this->assertSame($writerId, Book::query()->findOrFail($created->id)->actor_id);
        $this->assertRaised(RecordTransferred::class);
    }

    public function test_an_agent_that_writes_a_book_is_started_with_one_message_and_brings_its_project(): void
    {
        $this->actor();

        $project = $this->readyProject('/projects/atlas');
        $other = $this->readyProject('/projects/borealis');
        $agent = $this->agentWithProjects($project);

        Queue::fake([ReplyToMessage::class]);

        $book = $this->bookBy($agent, $other->id);

        $this->assertSame($agent->actorId, $book->actor_id);
        $this->assertSame($project->id, $book->project_id->get());

        $message = Message::queryUnder(Inbox::query())->sole();

        foreach (['Shop', "book:{$book->id}", 'What it costs.', 'The question', 'Sources'] as $words) {
            $this->assertStringContainsString($words, $message->body);
        }

        $this->assertSame($this->current()->actor()->actorId(), $message->actor_id);

        Queue::assertPushedTimes(ReplyToMessage::class, 1);
        Queue::assertPushed(
            ReplyToMessage::class,
            static fn (ReplyToMessage $job): bool => $job->actorId === $agent->actorId,
        );
    }

    public function test_the_message_stands_in_the_chat_the_maker_has_with_the_agent_alone(): void
    {
        $maker = $this->actor();
        $agent = $this->agentActor();
        $another = $this->agentOn($this->codexAccount('Another'));

        Queue::fake([ReplyToMessage::class]);

        $chat = $this->openInbox('Shop', $maker, $agent);
        $this->openInbox('Team', $maker, $agent, $another);

        $this->bookBy($agent);

        $this->assertSame($chat->id, Message::queryUnder(Inbox::query())->sole()->inbox_id);
    }

    public function test_the_agent_is_to_ask_when_nobody_wrote_what_the_book_is_about(): void
    {
        $this->actor();

        $created = $this->dispatch(new CreateBookCommand(CreateBookData::new('Shop')));
        $prompt = Book::query()->findOrFail($created->id)->prompt();

        $this->assertStringContainsString(__('books.prompts.about_nothing'), $prompt);
    }

    public function test_a_book_a_user_writes_keeps_the_chosen_project_and_starts_nobody(): void
    {
        $maker = $this->actor();
        $project = $this->readyProject('/projects/atlas');

        Queue::fake([ReplyToMessage::class]);

        $this->assertSame($project->id, $this->bookBy($maker, $project->id)->project_id->get());
        $this->assertSame($project->id, $this->bookBy($this->newActor(), $project->id)->project_id->get());

        $this->assertDatabaseCount('messages', 0);
        Queue::assertNothingPushed();
    }

    /**
     * A book of two chapters that the writer writes, with the project chosen for it when there is one.
     */
    private function bookBy(Actor $writer, string|null $project = null): Book
    {
        $data = CreateBookData::new(
            'Shop',
            summary: 'What it costs.',
            project: $project,
            chapters: ['The question', 'Sources'],
            writer: $writer->actorId(),
        );

        return Book::query()->findOrFail($this->dispatch(new CreateBookCommand($data))->id);
    }
}
