<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Commands;

use Domain\Books\Commands\CreateBook\CreateBookCommand;
use Domain\Books\Commands\MoveBooksOfProject\MoveBooksOfProjectCommand;
use Domain\Books\Data\CreateBookData;
use Domain\Books\Events\BookMoved;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(MoveBooksOfProjectCommand::class)]
final class MoveBooksOfProjectTest extends EngineTestCase
{
    public function test_only_the_books_about_the_project_go_to_the_other_one(): void
    {
        $this->actor();

        [$left, $other, $destination] = array_map($this->projectId(...), ['Webshop', 'Counter', 'Stock']);
        $moved = $this->bookOfProject($left);
        $kept = $this->bookOfProject($other);

        $this->recordEvents();

        $this->dispatch(new MoveBooksOfProjectCommand($left, $destination));

        $this->assertDatabaseHas('books', [
            'id' => $moved,
            'project_id' => $destination,
        ]);

        $this->assertDatabaseHas('books', [
            'id' => $kept,
            'project_id' => $other,
        ]);

        $this->assertRaised(BookMoved::class);
    }

    /**
     * The id of a new project.
     */
    private function projectId(string $name): string
    {
        return $this->dispatch(new CreateProjectCommand(CreateProjectData::new($name)))->id;
    }

    /**
     * The id of a new book about the project.
     */
    private function bookOfProject(string $projectId): string
    {
        return $this->dispatch(new CreateBookCommand(CreateBookData::new('Planner', project: $projectId)))->id;
    }
}
