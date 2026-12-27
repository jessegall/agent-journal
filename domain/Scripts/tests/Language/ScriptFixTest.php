<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Language;

use Domain\Scripts\Data\ScriptCompilationData;
use Domain\Scripts\Data\ScriptFixData;
use Domain\Scripts\Language\ScriptFix;
use Domain\Scripts\Language\ScriptFormatter;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ScriptFix::class)]
final class ScriptFixTest extends EngineTestCase
{
    public function test_a_trigger_without_its_use_is_fixed_by_adding_the_use(): void
    {
        $fix = $this->fixOf("GLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON MessageCreated AS event\n  STOP\nEND\n");

        $this->assertSame(ScriptFix::addUse('Journal.Inboxes.Events')->text, $fix->text);
        $this->assertSame([1, 1, 0], [$fix->line, $fix->column, $fix->length]);
    }

    public function test_a_store_written_twice_is_fixed_by_writing_as_behind_the_second(): void
    {
        $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nLOCAL STORE reviews = 0\nLOCAL STORE reviews = 0\n\nON StopRequested AS hook\n  STOP\nEND\n";
        $fix = $this->writingFixOf($source);

        $this->assertStringEndsWith('local_reviews', $fix->text);
        $this->assertSame([6, 0], [$fix->line, $fix->column]);
    }

    public function test_a_script_out_of_order_is_fixed_by_formatting_it(): void
    {
        $source = "ON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n";

        $this->assertSame(ScriptFormatter::format($source), $this->fixOf($source)->text);
    }

    /**
     * The fix of the first problem of the text that has one.
     */
    private function fixOf(string $source): ScriptFixData
    {
        $problems = ScriptCompilationData::ofSource($source)->problems;
        $fixed = array_values(array_filter($problems, static fn ($problem): bool => $problem->fix->isDefined()));

        return $fixed[0]->fix->get();
    }

    /**
     * The fix that writes words at the end of a line.
     */
    private function writingFixOf(string $source): ScriptFixData
    {
        $label = ScriptFix::writeAtLineEnd(1, '')->label;
        $problems = ScriptCompilationData::ofSource($source)->problems;

        $problem = array_find(
            $problems,
            static fn ($problem): bool => $problem->fix->filter(
                static fn (ScriptFixData $fix): bool => $fix->label === $label,
            )->isDefined(),
        );

        return $problem->fix->get();
    }
}
