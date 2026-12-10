<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Processes;

use App\Deprecated\Access\Dtos\ShellNode;
use App\Deprecated\Processes\Dtos\ShellTree;
use App\Deprecated\Shell\Enums\AnalysisLimit;
use App\Deprecated\Shell\Enums\NodeType;
use App\Deprecated\Shell\Enums\ParseOutcome;
use Tests\Deprecated\Support\Processes\ParsesBashLines;
use Tests\Deprecated\Support\TestText;
use Tests\Deprecated\TestCase;

/**
 * The shell grammar builds the lossless tree and stops at its limits with a diagnostic only.
 */
final class ShellGrammarTest extends TestCase
{
    use ParsesBashLines;

    public function test_a_pipe_puts_two_commands_under_one_pipeline(): void
    {
        [$read, $first] = ['cat a', 'head -5'];
        $tree = $this->parse("{$read} | {$first}");
        $segments = $tree->executableSegments();

        $this->assertSame(ParseOutcome::Complete, $tree->outcome);
        $this->assertSame([$read, $first], $this->texts($tree, $segments));
        $this->assertSame(NodeType::Pipeline, $tree->node($segments[0]->parent)->type);
        $this->assertSame($segments[0]->parent, $segments[1]->parent);
    }

    public function test_a_command_after_and_stays_visible(): void
    {
        $remove = 'rm a';
        $tree = $this->parse("false && {$remove}");

        $this->assertSame(['false', $remove], $this->texts($tree, $tree->executableSegments()));
        $this->assertSame(NodeType::AndList, $tree->node($tree->executableSegments()[1]->parent)->type);
    }

    public function test_a_quoted_semicolon_stays_one_segment(): void
    {
        $this->assertCount(1, $this->parse('echo "a; b"')->executableSegments());
    }

    public function test_a_subshell_keeps_its_children_and_a_group_redirect_covers_the_group(): void
    {
        $enter = 'cd src';
        $subshell = $this->parse("({$enter} && make)");
        $group = $this->parse('{ git status; git diff; } > out.log');

        $this->assertSame([$enter, 'make'], $this->texts($subshell, $subshell->executableSegments()));
        $this->assertCount(1, $this->firstOfType($group, NodeType::Group)->redirects);
        $this->assertCount(2, $group->executableSegments());
        $this->assertSame([], $group->executableSegments()[0]->redirects);
    }

    public function test_a_substitution_is_read_into_children_of_its_command(): void
    {
        $inner = 'git rev-parse HEAD';
        $line = "echo \$({$inner})";
        $tree = $this->parse($line);
        $segments = $tree->executableSegments();

        $this->assertSame([$line, $inner], $this->texts($tree, $segments));
        $this->assertSame(NodeType::CommandSubstitution, $tree->node($tree->node($segments[1]->parent)->parent)->type);
    }

    public function test_an_unquoted_here_document_exposes_its_substitution(): void
    {
        $remove = 'rm a';
        $tree = $this->parse(<<<TEXT
        cat <<EOF
        hi \$({$remove})
        EOF
        TEXT);

        $this->assertSame([$remove], array_slice($this->texts($tree, $tree->executableSegments()), 1));
    }

    public function test_a_shell_test_word_keeps_its_nested_command(): void
    {
        $tree = $this->parse('[[ $(true) = yes ]]');
        $segments = $tree->executableSegments();

        $this->assertSame(ParseOutcome::Complete, $tree->outcome);
        $this->assertCount(2, $segments);
        $this->assertSame('true', $segments[1]->range->slice($tree->source));
    }

    public function test_a_background_job_is_its_node(): void
    {
        $tree = $this->parse('sleep 5 & echo done');

        $this->assertSame(NodeType::Background, $tree->node($tree->executableSegments()[0]->parent)->type);
    }

    public function test_a_redirect_only_command_has_no_words(): void
    {
        $segments = $this->parse('> out.log')->executableSegments();

        $this->assertCount(1, $segments);
        $this->assertSame([], $segments[0]->words);
        $this->assertCount(1, $segments[0]->redirects);
    }

    public function test_an_empty_or_comment_line_is_complete_with_no_segment(): void
    {
        foreach (['', '   ', '# only a note'] as $line) {
            $tree = $this->parse($line);
            $this->assertSame(ParseOutcome::Complete, $tree->outcome, $line);
            $this->assertSame([], $tree->executableSegments(), $line);
        }
    }

    public function test_unfinished_syntax_is_invalid_with_its_position(): void
    {
        $this->assertSame(ParseOutcome::Invalid, $this->parse('echo "open')->outcome);
        $this->assertSame(ParseOutcome::Invalid, $this->parse("cat <<EOF\nno end")->outcome);
        $this->assertSame(ParseOutcome::Invalid, $this->parse('(git status')->outcome);
        $this->assertSame(ParseOutcome::Invalid, $this->parse('git status |')->outcome);
        $this->assertSame(5, $this->parse('echo "open')->diagnostic?->position);
    }

    public function test_loops_and_conditionals_are_unsupported_whole_constructs(): void
    {
        $after = 'echo after';
        $tree = $this->parse("for f in a b; do rm \"\$f\"; done; {$after}");

        $this->assertSame(ParseOutcome::Unsupported, $tree->outcome);
        $this->assertSame(NodeType::Unsupported, $tree->children($tree->root)[0]->type);
        $this->assertSame([$after], $this->texts($tree, $tree->executableSegments()));
    }

    public function test_the_limits_keep_only_a_diagnostic(): void
    {
        $tooLong = $this->parse(str_repeat('a', AnalysisLimit::SourceBytes->value + 1));
        $tooMany = $this->parse(implode(';', array_fill(0, AnalysisLimit::ExecutableSegments->value + 1, 'true')));
        $tooDeep = $this->parse(
            str_repeat('( ', AnalysisLimit::Depth->value + 1).'true'.str_repeat(' )', AnalysisLimit::Depth->value + 1),
        );

        foreach ([$tooLong, $tooMany, $tooDeep] as $tree) {
            $this->assertSame(ParseOutcome::LimitExceeded, $tree->outcome);
            $this->assertSame([], $tree->executableSegments());
        }

        $this->assertNotNull($tooMany->diagnostic);
        $this->assertNotNull($tooDeep->diagnostic);
        $this->assertStringContainsString('1024', TestText::words($tooMany->diagnostic->reason));
        $this->assertStringContainsString('depth', TestText::words($tooDeep->diagnostic->reason));
    }

    /**
     * @param  list<ShellNode>  $nodes
     * @return list<string>
     */
    private function texts(ShellTree $tree, array $nodes): array
    {
        return array_map(fn (ShellNode $node) => $node->range->slice($tree->source), $nodes);
    }

    private function firstOfType(ShellTree $tree, NodeType $type): ShellNode
    {
        foreach ($tree->nodes as $node) {
            if ($node->type === $type) {
                return $node;
            }
        }

        $this->fail("The tree has no {$type->value} node.");
    }
}
