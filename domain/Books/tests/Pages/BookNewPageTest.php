<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Pages;

use Domain\Books\Commands\CreateBook\CreateBookCommand;
use Domain\Books\Enums\BookType;
use Domain\Books\Http\Pages\BookNewPage;
use Domain\Books\Models\Book;
use Domain\Projects\Tests\Support\SeedsAgentProjects;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SwitchesPages;

#[TestSubject(BookNewPage::class)]
final class BookNewPageTest extends EngineTestCase
{
    use SeedsAgentProjects;
    use SwitchesPages;

    public function test_the_form_starts_with_the_type_of_its_address(): void
    {
        $actor = $this->actor();

        $this->get('/books/new/research')->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('books/New')
            ->where('title', __('books.frontend.new.title'))
            ->where('newBook.type', 'research')
            ->where('newBook.types.2.chapters', BookType::Research->chapterTitles())
            ->where('newBook.types.3.chapters', [])
            ->where('newBook.writers.0.choices.0.value', $actor->actorId())
            ->where('newBook.writers.0.choices.0.isAgent', false)
            ->where('newBook.writer', $actor->actorId())
            ->missing('writerProject')
            ->etc());
    }

    public function test_the_user_writes_the_book_until_an_agent_is_chosen(): void
    {
        $actor = $this->actor();
        $agent = $this->agentActor();

        $this->get('/books/new/empty')->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('newBook.writer', $actor->actorId())
            ->where('newBook.writers.0.choices.0.value', $agent->actorId())
            ->where('newBook.writers.0.choices.0.isAgent', true)
            ->etc());
    }

    public function test_the_page_names_the_project_of_the_agent_that_is_chosen(): void
    {
        $this->actor();

        $project = $this->readyProject('/projects/atlas');
        $agent = $this->agentWithProjects($project);

        $this->assertSame($project->name, $this->writerProject($agent->actorId));
        $this->assertNull($this->writerProject($this->agentActor()->actorId()));
    }

    public function test_the_page_names_no_project_of_an_agent_the_user_cannot_choose(): void
    {
        $this->actor();

        $agent = $this->agentWithProjects($this->readyProject('/projects/atlas'));

        $this->actor();

        $this->assertNull($this->writerProject($agent->actorId));
    }

    public function test_a_type_that_does_not_exist_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/books/new/novel')->assertNotFound();
    }

    public function test_the_form_makes_the_book_and_opens_it(): void
    {
        $actor = $this->actor();

        $response = $this->post(route('actions.run', ['command' => class_basename(CreateBookCommand::class)]), [
            'title' => 'Opening a second shop',
            'summary' => 'What it costs.',
            'project' => '',
            'writer' => $actor->actorId(),
            'type' => 'research',
            'chapters' => ['The question', 'Sources'],
        ]);

        $book = Book::query()->sole();

        $response->assertRedirect($book->address());

        $this->assertSame($actor->actorId(), $book->actor_id);
        $this->assertSame(BookType::Research, $book->type);
        $this->assertSame(['The question', 'Sources'], $book->allChaptersInOrder()->pluck('title')->all());
    }

    /**
     * The project the page names once the agent is chosen.
     */
    private function writerProject(string $actorId): string|null
    {
        $shown = $this->openWhole('/books/new/empty');

        return $this->reload($shown, 'writerProject', "/books/new/empty?writer={$actorId}")
            ->assertOk()
            ->json('props.writerProject');
    }
}
