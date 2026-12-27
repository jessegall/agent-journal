<?php

declare(strict_types=1);

namespace Tests\Engine\Overview;

use App\Engine\Overview\RecordLines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * @internal
 */
#[TestSubject(RecordLines::class)]
final class RecordLinesTest extends EngineTestCase
{
    public function test_a_record_reads_as_lines_with_its_lists_under_their_names(): void
    {
        $lines = RecordLines::of([
            'number' => 12,
            'title' => 'Fix the gate',
            'outcome' => null,
            'brief' => "Hang it.\nOil it.",
            'comments' => [],
            'logs' => [
                ['number' => 1, 'from' => 'Ada', 'text' => 'The hinge is in.', 'isImportant' => false],
                ['number' => 2, 'from' => 'Ada', 'text' => "Two parts:\nleft and right."],
            ],
        ]);

        $this->assertSame([
            'number: 12',
            'title: Fix the gate',
            "brief: Hang it.\n  Oil it.",
            'logs:',
            '- 1 · Ada · The hinge is in.',
            "- 2 · Ada · Two parts:\n    left and right.",
        ], $lines);
    }

    public function test_a_list_inside_an_entry_stands_under_it(): void
    {
        $lines = RecordLines::of([
            'phases' => [
                ['title' => 'First', 'tasks' => [['task' => 'task:1', 'status' => 'started'], ['task' => 'task:2']]],
            ],
        ]);

        $this->assertSame(
            ['phases:', '- First', '  tasks:', '  - task:1 · started', '  - task:2'],
            $lines,
        );
    }
}
