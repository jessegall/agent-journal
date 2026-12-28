<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Shell\Commands\LearnShellClassification\LearnShellClassificationCommand;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Data\LearnShellClassificationData;
use App\Engine\Shell\Lines;
use App\Engine\Shell\Lines\Dto\Argument;
use App\Engine\Shell\Lines\Dto\ShellLine;
use App\Engine\Shell\Lines\Enums\Action;
use App\Engine\Shell\Lines\Enums\ArgumentValueType;
use App\Engine\Shell\Lines\Enums\Join;
use App\Engine\Shell\Lines\Enums\LineOutcome;
use App\Engine\Shell\Lines\Enums\RedirectType;
use App\Engine\Shell\Lines\Enums\UnresolvedReason;
use App\Engine\Shell\Models\Support\ShapeClassificationSchemaBuilder;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Reads commands with the real program in Rust, so both sides agree on every value.
 */
#[TestSubject(Lines\ShellLineReader::class)]
final class ShellLineReaderTest extends EngineTestCase
{
    public function test_a_line_gives_its_segments_with_what_each_of_them_does(): void
    {
        $line = $this->read('cat app.log && mvn test 2>> out.txt');

        $this->assertSame(LineOutcome::Complete, $line->outcome);
        $this->assertCount(2, $line->segments);
        $this->assertSame([Action::Read], $line->segments[0]->does->actions);
        $this->assertSame(Join::And, $line->segments[0]->join);
        $this->assertSame('cat <path>', $line->segments[0]->shape->get());
        $this->assertSame('mvn test 2>> out.txt', $line->textOf($line->segments[1]));
        $this->assertSame('mvn', $line->segments[1]->programName()->get());
        $this->assertContains(Action::Verification, $line->segments[1]->does->actions);
        $this->assertSame(RedirectType::Append, $line->segments[1]->redirects[0]->type);
        $this->assertSame(2, $line->segments[1]->redirects[0]->descriptor->get());
        $this->assertSame('out.txt', $line->segments[1]->redirects[0]->target->literal()->get());
        $this->assertTrue($line->isKnown);
        $this->assertFalse($line->isReadOnly);
        $this->assertFalse($line->isSingleCommand);
    }

    public function test_a_word_with_a_variable_has_no_text_until_the_line_runs(): void
    {
        $argument = $this->read('cat "a $FILE"')->segments[0]->arguments[0];

        $this->assertTrue($argument->literal()->isEmpty());
        $this->assertSame(ArgumentValueType::DoubleQuoted, $argument->values[0]->type);
        $this->assertSame('a ', $argument->values[0]->values[0]->text->get());
        $this->assertSame(ArgumentValueType::Parameter, $argument->values[0]->values[1]->type);
    }

    public function test_the_text_in_the_line_comes_along(): void
    {
        $line = $this->read("python3 - <<'END'\nprint(1)\nEND\n");
        $document = $line->segments[0]->redirects[0]->hereDocument->get();

        $this->assertSame('END', $document->delimiter);
        $this->assertTrue($document->isQuoted);
        $this->assertStringContainsString('print(1)', $document->body->slice($line->source));
    }

    public function test_the_command_behind_the_wrappers_is_named(): void
    {
        $segment = $this->read('docker compose exec app timeout 5 ./run.sh -x')->segments[0];
        $words = array_map(static fn (Argument $word): string => $word->literal()->get(), $segment->wordsBehindWrappers());

        $this->assertSame(['./run.sh', '-x'], $words);
        $this->assertTrue($segment->runsInContainer());
        $this->assertSame([], $this->read('sudo $TOOL')->segments[0]->wordsBehindWrappers());
    }

    public function test_what_agents_said_answers_for_a_command_no_rule_covers(): void
    {
        $this->app->make(ShapeClassificationSchemaBuilder::class)->rebuild();

        $unknown = $this->read('zork --fast build/out');

        $this->assertFalse($unknown->isKnown);
        $this->assertSame([UnresolvedReason::UnknownProgram], $unknown->segments[0]->does->unresolved);

        $data = LearnShellClassificationData::new('zork --fast other/out', [Action::Read, Action::Build]);

        $this->actor();
        $this->dispatch(new LearnShellClassificationCommand($data));
        $this->app->forgetScopedInstances();

        $known = $this->read('zork --fast build/out');

        $this->assertTrue($known->isKnown);
        $this->assertSame([Action::Read, Action::Build], $known->actions);
    }

    public function test_a_line_that_is_no_shell_has_no_segments_and_is_never_proven_to_only_read(): void
    {
        $line = $this->read("echo 'open");

        $this->assertSame(LineOutcome::Invalid, $line->outcome);
        $this->assertSame([], $line->segments);
        $this->assertFalse($line->isReadOnly);
    }

    private function read(string $command): ShellLine
    {
        return $this->app->make(ShellLineReader::class)->read($command);
    }
}
