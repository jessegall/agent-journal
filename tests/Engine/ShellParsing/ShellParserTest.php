<?php

declare(strict_types=1);

namespace Tests\Engine\ShellParsing;

use App\Engine\Shell\Parsing\Dto\CommandSegment;
use App\Engine\Shell\Parsing\Dto\ShellLine;
use App\Engine\Shell\Parsing\Enums\Join;
use App\Engine\Shell\Parsing\Enums\LineOutcome;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Parsing\Enums\ShellLimit;
use App\Engine\Shell\Parsing\Grammar\Nodes\CommandListNode;
use App\Engine\Shell\Parsing\Grammar\Nodes\CompoundNode;
use App\Engine\Shell\Parsing\Grammar\ShellParser;
use App\Engine\Shell\Parsing\Lexing\ShellLexer;
use App\Engine\Shell\Parsing\ShellLineReader;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;

#[EngineTest(ShellParser::class)]
final class ShellParserTest extends EngineTestCase
{
    /**
     * The here document.
     */
    private const string HERE_DOCUMENT = 'cat <<EOF';

    /**
     * The read.
     */
    private const string READ = 'cat a';

    /**
     * The first.
     */
    private const string FIRST = 'head -5';

    /**
     * The remove.
     */
    private const string REMOVE = 'rm a';

    /**
     * The enter.
     */
    private const string ENTER = 'cd src';

    /**
     * The inner.
     */
    private const string INNER = 'git rev-parse HEAD';

    /**
     * The after.
     */
    private const string AFTER = 'echo after';

    /**
     * The listed.
     */
    private const string LISTED = 'ls -la';

    public function test_a_pipe_joins_two_segments(): void
    {
        $line = $this->read(self::READ.' | '.self::FIRST);

        $this->assertSame(LineOutcome::Complete, $line->outcome);
        $this->assertSame([self::READ, self::FIRST], $this->textsOf($line));
        $this->assertSame([Join::Pipe, Join::End], $this->joinsOf($line));
    }

    public function test_a_segment_after_and_stays_visible(): void
    {
        $line = $this->read('false && '.self::REMOVE);

        $this->assertSame(['false', self::REMOVE], $this->textsOf($line));
        $this->assertSame([Join::And, Join::End], $this->joinsOf($line));
    }

    public function test_a_list_joins_its_segments_in_sequence_and_a_trailing_ampersand_runs_in_the_background(): void
    {
        $this->assertSame([Join::Sequence, Join::Or, Join::End], $this->joinsOf($this->read('a; b || c;')));
        $this->assertSame([Join::Background, Join::End], $this->joinsOf($this->read('sleep 5 & echo done')));
        $this->assertSame([Join::Background], $this->joinsOf($this->read('sleep 5 &')));
    }

    public function test_a_quoted_semicolon_stays_one_segment(): void
    {
        $this->assertCount(1, $this->read('echo "a; b"')->segments);
    }

    public function test_a_subshell_keeps_its_segments_and_a_group_redirect_covers_the_group(): void
    {
        $subshell = $this->read('('.self::ENTER.' && make)');
        $groupLine = '{ git status; git diff; } > out.log';
        $group = $this->read($groupLine);
        $tree = $this->parse($groupLine);

        $this->assertSame([self::ENTER, 'make'], $this->textsOf($subshell));
        $this->assertCount(2, $group->segments);
        $this->assertSame([], $group->segments[0]->redirects);
        $this->assertInstanceOf(CompoundNode::class, $tree->items->nodes[0]);
        $this->assertCount(1, $tree->items->nodes[0]->redirects);
    }

    public function test_a_substitution_gives_segments_after_the_command_holding_it(): void
    {
        $source = 'echo $('.self::INNER.')';

        $this->assertSame([$source, self::INNER], $this->textsOf($this->read($source)));
    }

    public function test_an_unquoted_here_document_gives_the_segments_of_its_substitution(): void
    {
        $line = $this->read(self::HERE_DOCUMENT."\nhi \$(".self::REMOVE.")\nEOF");

        $this->assertSame([self::HERE_DOCUMENT, self::REMOVE], $this->textsOf($line));
    }

    public function test_a_shell_test_keeps_its_nested_command(): void
    {
        $line = $this->read('[[ $(true) = yes ]]');

        $this->assertSame(LineOutcome::Complete, $line->outcome);
        $this->assertCount(2, $line->segments);
        $this->assertSame('true', $line->textOf($line->segments[1]));
    }

    public function test_a_segment_of_only_a_redirect_has_no_program(): void
    {
        $segments = $this->read('> out.log')->segments;

        $this->assertCount(1, $segments);
        $this->assertTrue($segments[0]->program->isEmpty());
        $this->assertCount(1, $segments[0]->redirects);
    }

    public function test_a_segment_names_its_program_its_arguments_and_its_assignments(): void
    {
        $segment = $this->read('LANG=C git log --oneline')->segments[0];

        $this->assertSame('git', $segment->program->get()->literal()->get());
        $this->assertCount(2, $segment->arguments);
        $this->assertCount(1, $segment->assignments);
    }

    public function test_an_empty_or_comment_line_is_complete_with_no_segment(): void
    {
        foreach ([
            '',
            '   ',
            '# only a note',
        ] as $source) {
            $line = $this->read($source);

            $this->assertSame(LineOutcome::Complete, $line->outcome, $source);
            $this->assertSame([], $line->segments, $source);
        }
    }

    public function test_unfinished_syntax_is_invalid_with_its_position(): void
    {
        foreach ([
            'echo "open',
            "cat <<EOF\nno end",
            '(git status',
            'git status |',
            'foreach f (a b) ls; end',
        ] as $source) {
            $this->assertSame(LineOutcome::Invalid, $this->read($source)->outcome, $source);
        }

        $this->assertSame(5, $this->read('echo "open')->diagnostic->get()->position);
    }

    public function test_loops_conditionals_and_functions_are_unsupported_and_the_segments_after_them_are_read(): void
    {
        $sources = [
            'for f in a b; do rm "$f"; done; '.self::AFTER,
            'if true; then ls; fi && '.self::AFTER,
            'while read -r line; do pwd; done < notes.txt && '.self::AFTER,
            'greet() { echo hi; }; '.self::AFTER,
            '(( n = 1 << 2 )); '.self::AFTER,
        ];

        foreach ($sources as $source) {
            $line = $this->read($source);

            $this->assertSame(LineOutcome::Unsupported, $line->outcome, $source);
            $this->assertSame([self::AFTER], $this->textsOf($line), $source);
        }
    }

    public function test_the_limits_keep_only_a_diagnostic(): void
    {
        $depth = ShellLimit::Depth->value + 1;
        $tooLong = $this->read(str_repeat('a', ShellLimit::SourceBytes->value + 1));
        $tooMany = $this->read(implode(';', array_fill(0, ShellLimit::Segments->value + 1, 'true')));
        $tooDeep = $this->read(str_repeat('( ', $depth).'true'.str_repeat(' )', $depth));

        foreach ([
            $tooLong,
            $tooMany,
            $tooDeep,
        ] as $line) {
            $this->assertSame(LineOutcome::LimitExceeded, $line->outcome);
            $this->assertSame([], $line->segments);
        }

        $this->assertStringContainsString('1024', $tooMany->diagnostic->get()->reason);
        $this->assertStringContainsString('depth', $tooDeep->diagnostic->get()->reason);
    }

    public function test_a_line_continuation_stays_inside_its_segment(): void
    {
        $continued = self::LISTED." \\\n  --flag value";
        $source = "{$continued} && ".self::LISTED;

        $this->assertSame([$continued, self::LISTED], $this->textsOf($this->read($source)));
    }

    /**
     * A bash line read into its segments.
     */
    private function read(string $source): ShellLine
    {
        return $this->app->make(ShellLineReader::class)->read($source, ShellDialect::Bash);
    }

    /**
     * The parse tree of a bash line.
     */
    private function parse(string $source): CommandListNode
    {
        $lexed = $this->app->make(ShellLexer::class)->lex($source, ShellDialect::Bash);

        return $this->app->make(ShellParser::class)->parse($lexed);
    }

    /**
     * The text of every segment of the line.
     *
     * @param  ShellLine  $line
     * @return list<string>
     */
    private function textsOf(ShellLine $line): array
    {
        return array_map($line->textOf(...), $line->segments);
    }

    /**
     * The join after every segment of the line.
     *
     * @param  ShellLine  $line
     * @return list<Join>
     */
    private function joinsOf(ShellLine $line): array
    {
        return array_map($this->joinOf(...), $line->segments);
    }

    /**
     * The join after a segment.
     */
    private function joinOf(CommandSegment $segment): Join
    {
        return $segment->join;
    }
}
