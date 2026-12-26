<?php

declare(strict_types=1);

namespace Tests\Engine\ShellComparing;

use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Commands\LearnShellClassification\LearnShellClassificationCommand;
use App\Engine\Shell\Comparing\Data\SegmentReadingData;
use App\Engine\Shell\Comparing\LineReadingWriter;
use App\Engine\Shell\Data\LearnShellClassificationData;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(LineReadingWriter::class)]
final class LineReadingWriterTest extends EngineTestCase
{
    public function test_a_line_is_written_down_with_its_commands_and_what_they_do(): void
    {
        $writer = $this->app->make(LineReadingWriter::class);

        $reading = $writer->readingOf($writer->questionOf('cat app.log && npm test -- "$FILE"', ShellDialect::Bash));

        $this->assertSame('complete', $reading->outcome);
        $this->assertSame(['read', 'verification'], $reading->actions);
        $this->assertFalse($reading->isReadOnly);
        $this->assertSame(['cat', 'npm'], array_map(self::programOf(...), $reading->segments));
        $this->assertSame(['test', '--', '"$FILE"'], $reading->segments[1]->arguments);
        $this->assertSame([2], $reading->segments[1]->dynamicArguments);
        $this->assertStringContainsString('<1>', $reading->wrapped);
        $this->assertStringContainsString('<2>', $reading->wrapped);
    }

    public function test_an_empty_text_is_no_program(): void
    {
        $writer = $this->app->make(LineReadingWriter::class);

        $segment = $writer->readingOf($writer->questionOf("'' a", ShellDialect::Bash))->segments[0];

        $this->assertTrue($segment->program->isEmpty());
        $this->assertTrue($segment->shape->isEmpty());
    }

    public function test_the_question_holds_the_actions_agents_gave_for_the_commands_in_the_line(): void
    {
        $this->actingOwner();
        $this->dispatch(new LearnShellClassificationCommand(
            LearnShellClassificationData::new('shipit now', [Action::Network]),
        ));

        $writer = $this->app->make(LineReadingWriter::class);
        $question = $writer->questionOf('shipit now; cat a', ShellDialect::Bash);

        $this->assertSame(['shipit now' => ['network']], $question->learned);
        $this->assertTrue($writer->readingOf($question)->isKnown);
    }

    /**
     * The program the segment runs.
     */
    private static function programOf(SegmentReadingData $segment): string
    {
        return $segment->program->get();
    }
}
