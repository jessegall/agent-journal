<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Pages;

use Domain\Books\Commands\CreateBook\CreateBookCommand;
use Domain\Books\Enums\BookType;
use Domain\Books\Http\Pages\BookNewPage;
use Domain\Books\Models\Book;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(BookNewPage::class)]
final class BookNewPageTest extends EngineTestCase
{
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
            ->etc());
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
}
