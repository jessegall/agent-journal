<?php

declare(strict_types=1);

namespace Domain\Notes\Tests\Overview;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Notes\Overview\NoteOverviewSection;
use Domain\Notes\Tests\Support\SeedsNotes;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoteOverviewSection::class)]
final class NoteOverviewSectionTest extends EngineTestCase
{
    use SeedsNotes;

    public function test_an_agent_reads_the_notes_of_the_project_it_works_in_and_of_no_other(): void
    {
        $user = $this->actor();
        $project = $this->project();
        $note = $this->note($project->id, text: "203.0.113.7\n\nOnly for tests.");

        $this->note($this->project('Stock')->id, 'Staging database');

        $this->workIn(new Some($project->id));

        $line = __('notes.overview.note', [
            'id' => $note->id,
            'number' => $note->number,
            'title' => 'Test server',
            'line' => '203.0.113.7',
        ]);

        $this->assertSame([$line], $this->app->make(NoteOverviewSection::class)->linesFor($user));

        $this->workIn(new None());

        $this->assertSame([], $this->app->make(NoteOverviewSection::class)->linesFor($user));
    }

    public function test_thirty_notes_are_named_and_the_others_counted(): void
    {
        $user = $this->actor();
        $project = $this->project();

        foreach (range(1, 32) as $number) {
            $this->note($project->id, "Fact {$number}");
        }

        $this->workIn(new Some($project->id));

        $lines = $this->app->make(NoteOverviewSection::class)->linesFor($user);

        $this->assertCount(31, $lines);
        $this->assertSame(trans_choice('notes.overview.left_out', 2), array_last($lines));
    }
}
