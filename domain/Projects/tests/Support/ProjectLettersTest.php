<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\ProjectLetters;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectLetters::class)]
final class ProjectLettersTest extends EngineTestCase
{
    public function test_the_letters_come_from_the_name_with_a_digit_when_they_are_taken(): void
    {
        $this->assertSame('AJ', ProjectLetters::of('Agent Journal', []));
        $this->assertSame('WEB', ProjectLetters::of('Website', []));
        $this->assertSame('AJ6', ProjectLetters::of('agent-journal-6', []));
        $this->assertSame('PR', ProjectLetters::of('日', []));
        $this->assertSame('AJ3', ProjectLetters::of('Agent Journal', ['AJ', 'AJ2']));
        $this->assertSame('ABCD2', ProjectLetters::of('A big cat does eat', ['ABCDE']));
    }

    public function test_every_project_has_letters_of_its_own_and_takes_others_that_are_free(): void
    {
        $this->actor();

        $first = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Agent Journal')));
        $second = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Agent Journal')));

        $this->assertSame(['AJ', 'AJ2'], [$first->shortName, $second->shortName]);

        $this->assertThrows(
            fn () => $this->dispatch(new UpdateProjectCommand($second->id, UpdateProjectData::new(shortName: 'AJ'))),
            ProjectRefused::class,
        );

        $changed = $this->dispatch(new UpdateProjectCommand($second->id, UpdateProjectData::new(shortName: 'JOURN')));

        $this->assertSame('JOURN', $changed->shortName);
        $this->assertThrows(fn () => UpdateProjectData::new(shortName: 'too long'), ValidationException::class);
    }

    public function test_existing_projects_get_letters(): void
    {
        $this->actor();

        foreach (['Website', 'Web shop', 'Website'] as $name) {
            $this->dispatch(new CreateProjectCommand(CreateProjectData::new($name)));
        }

        $file = '2026_12_31_460000_give_every_project_letters.php';
        $migration = require base_path("domain/Projects/database/migrations/{$file}");

        $migration->down();
        $migration->up();

        $this->assertSame(
            ['WEB', 'WS', 'WEB2'],
            Project::query()->orderBy('number')->pluck('short_name')->all(),
        );
    }

    public function test_the_choices_come_a_group_at_a_time_and_each_once(): void
    {
        $first = ProjectLetters::choicesOf('Website', 0);
        $second = ProjectLetters::choicesOf('Website', 1);

        $this->assertSame(['WEB', 'WEB2', 'WEB3'], array_slice($first, 0, 3));
        $this->assertSame([], array_intersect($first, $second));
        $this->assertSame(ProjectLetters::of('Website', $first), $second[0]);
    }
}
