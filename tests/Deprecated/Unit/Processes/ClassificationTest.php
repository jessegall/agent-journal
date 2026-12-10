<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Processes;

use App\Deprecated\Access\Dtos\ClassFact;
use App\Agents\Dtos\AgentText;
use App\Deprecated\Bus\Dtos\RuleOrigin;
use App\Deprecated\Bus\Dtos\SyntaxOrigin;
use App\Deprecated\Shell\Data\ShellClassSet;
use App\Deprecated\Shell\Dtos\Classification;
use App\Deprecated\Shell\Dtos\SegmentClassification;
use App\Deprecated\Shell\Dtos\UnresolvedFact;
use App\Deprecated\Shell\Enums\OutputRequirement;
use App\Deprecated\Shell\Enums\ShellClass;
use App\Deprecated\Shell\Enums\ShellType;
use App\Deprecated\Shell\Enums\UnresolvedType;
use Tests\Deprecated\Support\Processes\ParsesBashLines;
use Tests\Deprecated\TestCase;

/**
 * A classification unions the facts of its segments and redirects, keeps where each came from, and stays unknown while
 * anything is unresolved.
 */
final class ClassificationTest extends TestCase
{
    use ParsesBashLines;

    private const string VERIFICATION_LABEL = 'Tests and checks';

    public function test_a_redirect_writes_while_the_program_reads_each_on_its_node(): void
    {
        $tree = $this->parse('cat a > b');
        $cat = $tree->executableSegments()[0];
        $classification = new Classification(
            $tree,
            [$this->segment($cat->id, ShellClass::Read)],
            [new ClassFact(ShellClass::Write, $cat->id, new SyntaxOrigin('redirect'), 'the > redirect writes b')],
        );

        $this->assertSame([ShellClass::Read, ShellClass::Write], $classification->requiredClasses()->classes);
        $this->assertSame($cat->id, $classification->syntaxFacts[0]->node);
        $this->assertSame('syntax:redirect', $classification->syntaxFacts[0]->origin->reference());
        $this->assertTrue($classification->changesFiles());
    }

    public function test_a_chain_requires_the_union_of_its_segments(): void
    {
        $tree = $this->parse('cat a && rm a');
        [$cat, $rm] = $tree->executableSegments();
        $classification = new Classification(
            $tree,
            [$this->segment($cat->id, ShellClass::Read), $this->segment($rm->id, ShellClass::Delete)],
            [],
        );

        $this->assertSame([ShellClass::Read, ShellClass::Delete], $classification->requiredClasses()->classes);
        $this->assertTrue($classification->isKnown());
    }

    public function test_an_unresolved_fact_keeps_the_command_unknown(): void
    {
        $tree = $this->parse('frobnicate --all');
        $node = $tree->executableSegments()[0]->id;
        $reason = AgentText::of('core.shell.no_rule_for_program', ['program' => 'frobnicate']);
        $unknown = new SegmentClassification(
            $node,
            [],
            [new UnresolvedFact(UnresolvedType::UnknownProgram, $node, $reason)],
            ShellType::Unknown,
        );
        $classification = new Classification($tree, [$unknown], []);

        $this->assertFalse($classification->isKnown());
        $this->assertSame(UnresolvedType::UnknownProgram, $classification->unresolved()[0]->type);
        $this->assertTrue($classification->changesFiles());
    }

    public function test_class_sets_hold_exact_members_and_a_validation_keeps_its_whole_output(): void
    {
        $granted = ShellClassSet::of(ShellClass::Edit, ShellClass::Read);
        $wanted = ShellClassSet::of(ShellClass::Write, ShellClass::Read);

        $this->assertFalse($granted->contains(ShellClass::Write));
        $this->assertSame([ShellClass::Write], $wanted->missingFrom($granted)->classes);
        $this->assertSame(self::VERIFICATION_LABEL, ShellClass::Verification->label());
        $this->assertSame(
            OutputRequirement::Full,
            new SegmentClassification(0, [], [], ShellType::Verification)->outputRequirement(),
        );
        $this->assertSame(
            OutputRequirement::Ordinary,
            new SegmentClassification(0, [], [], ShellType::Ordinary)->outputRequirement(),
        );
    }

    private function segment(int $node, ShellClass $class): SegmentClassification
    {
        return new SegmentClassification(
            $node,
            [new ClassFact($class, $node, new RuleOrigin('fixture', 1), 'declared')],
            [],
            ShellType::Ordinary,
        );
    }
}
