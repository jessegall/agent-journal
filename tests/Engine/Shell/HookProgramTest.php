<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Shell\Contracts\LineWrapper;
use App\Engine\Shell\Contracts\SegmentShape;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Exceptions\HookProgramAway;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use App\Engine\Shell\Lines\HookProgram;
use Illuminate\Support\Sleep;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Asks the real program in Rust how a command runs in the shell executor, and what happens when it does not answer.
 */
#[TestSubject(HookProgram::class)]
final class HookProgramTest extends EngineTestCase
{
    public function test_a_wrapped_line_names_the_id_of_each_command(): void
    {
        $line = $this->app->make(ShellLineReader::class)->read('cat a | sort');
        $wrapped = $this->app->make(LineWrapper::class)->wrap($line);
        $texts = array_map(static fn (WrappedSegmentData $segment): string => $segment->text, $wrapped->segments);

        $this->assertTrue($wrapped->isWrapped());
        $this->assertSame(['cat a', 'sort'], $texts);

        foreach ($wrapped->segments as $segment) {
            $this->assertStringContainsString("journal-command-executor {$segment->id} ", $wrapped->source);
        }
    }

    public function test_a_command_shown_without_the_text_it_reads_keeps_its_shape(): void
    {
        $shapes = $this->app->make(SegmentShape::class);

        $this->assertSame($shapes->ofCommand('zork --fast'), $shapes->ofCommand("zork --fast <<'END'"));
        $this->assertSame('$TOOL now', $shapes->ofCommand('$TOOL now'));
    }

    public function test_a_program_that_is_away_is_asked_again_before_the_question_fails(): void
    {
        Sleep::fake();

        config(['journal.hooks.address' => 'http://127.0.0.1:1']);

        try {
            $this->app->make(ShellLineReader::class)->read('true');

            $this->fail('The program answered.');
        } catch (HookProgramAway $away) {
            $this->assertSame(503, $away->getStatusCode());
        }

        Sleep::assertSequence([
            Sleep::for(100)->milliseconds(),
            Sleep::for(300)->milliseconds(),
            Sleep::for(1000)->milliseconds(),
        ]);
    }
}
