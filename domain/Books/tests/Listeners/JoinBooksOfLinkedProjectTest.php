<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Listeners;

use Domain\Books\Commands\CreateBook\CreateBookCommand;
use Domain\Books\Commands\MoveBooksOfProject\MoveBooksOfProjectCommand;
use Domain\Books\Data\CreateBookData;
use Domain\Books\Listeners\JoinBooksOfLinkedProject;
use Domain\Books\Models\Book;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Events\ProjectFolderLinked;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectResource;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(JoinBooksOfLinkedProject::class)]
#[CommandTest(MoveBooksOfProjectCommand::class)]
final class JoinBooksOfLinkedProjectTest extends EngineTestCase
{
    public function test_the_books_of_a_project_follow_it_into_the_one_that_holds_its_folder(): void
    {
        $this->actor();

        $joined = $this->project('Webshop');
        $holding = $this->project('Stock');
        $book = $this->dispatch(new CreateBookCommand(CreateBookData::new('Planner', project: $joined->id)));
        $linked = new ProjectFolderLinked($joined->id, $joined->number);
        $listener = $this->app->make(JoinBooksOfLinkedProject::class);

        $listener->handle($linked);
        $this->assertSame($joined->id, Book::query()->findOrFail($book->id)->project_id->get());

        Project::query()->whereKey($joined->id)->update(['joined_project_id' => $holding->id]);

        $listener->handle($linked);
        $this->assertSame($holding->id, Book::query()->findOrFail($book->id)->project_id->get());
    }

    private function project(string $name): ProjectResource
    {
        return $this->dispatch(new CreateProjectCommand(CreateProjectData::new($name)));
    }
}
