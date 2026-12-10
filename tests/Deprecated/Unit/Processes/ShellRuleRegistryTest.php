<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Processes;

use App\Deprecated\Bus\Contracts\PipelineRunner as PipelineRunnerContract;
use App\Deprecated\Bus\Pipelines\Support\PipelineRunner;
use App\Deprecated\Processes\Dtos\ProgramIdentity;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Shell\Data\ArgumentGrammar;
use App\Deprecated\Shell\Data\ProgramSpelling;
use App\Deprecated\Shell\Data\RuleReference;
use App\Deprecated\Shell\Data\RuleScope;
use App\Deprecated\Shell\Data\ShellClassSet;
use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\Dtos\UnresolvedFact;
use App\Deprecated\Shell\Enums\OperandType;
use App\Deprecated\Shell\Enums\ShellClass;
use App\Deprecated\Shell\Enums\UnresolvedType;
use App\Deprecated\Shell\Exceptions\ShellRuleConflict;
use App\Deprecated\Shell\ShellRuleRegistry;
use App\Engine\Reflection\CachedReflectorFactory;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Deprecated\Support\Syntax\TreeParser;
use Illuminate\Container\Container;
use Illuminate\Contracts\Container\Container as ContainerContract;
use Tests\Deprecated\TestCase;

/**
 * Command rules are matched by their declared words, never by order or priority, and conflicting declarations stop
 * start-up naming both owners.
 */
final class ShellRuleRegistryTest extends TestCase
{
    public function test_the_list_and_delete_forms_of_git_branch_each_match_their_rule(): void
    {
        $registry = ShellRuleRegistry::from([$this->branchDelete(), $this->branchList()]);

        $this->assertSame('core.git.branch-list', $this->match($registry, 'git branch --show-current')->id);
        $this->assertSame('core.git.branch-delete', $this->match($registry, 'git branch -D old')->id);
    }

    public function test_registration_order_never_changes_the_winner(): void
    {
        $forward = ShellRuleRegistry::from([$this->branchList(), $this->branchDelete()]);
        $backward = ShellRuleRegistry::from([$this->branchDelete(), $this->branchList()]);

        $expected = $this->match($forward, 'git branch -D x')->id;
        $actual = $this->match($backward, 'git branch -D x')->id;
        $this->assertSame(
            $expected,
            $actual,
        );
    }

    public function test_words_no_rule_accepts_are_unresolved_and_never_pass(): void
    {
        $registry = ShellRuleRegistry::from([$this->branchList(), $this->branchDelete()]);

        $this->assertSame(UnresolvedType::UnknownOption, $this->refusal($registry, 'git branch --force')->type);
        $this->assertSame('core.shell.option_required', $this->refusal($registry, 'git branch new-name')->reason->key);
        $this->assertSame(UnresolvedType::UnknownSubcommand, $this->refusal($registry, 'git frobnicate')->type);
        $this->assertSame(UnresolvedType::UnknownProgram, $this->refusal($registry, 'frob it')->type);
    }

    public function test_one_id_from_two_owners_stops_start_up_naming_both(): void
    {
        $module = $this->branchList()->ownedBy(RuleScope::module('acme', '2.0'), 1);

        $this->expectException(ShellRuleConflict::class);
        $this->expectExceptionMessage(ShellRuleConflict::sameId($module, $this->branchList())->getMessage());

        ShellRuleRegistry::from([$this->branchList(), $module]);
    }

    public function test_overlapping_rules_of_one_command_stop_start_up(): void
    {
        $alsoList = ShellRule::forProgram(
            'core.git.branch-show',
            new ProgramSpelling('git'),
            ['branch'],
            ArgumentGrammar::options(['--list']),
            ShellClassSet::of(ShellClass::Read),
        );

        $this->expectException(ShellRuleConflict::class);

        ShellRuleRegistry::from([$this->branchList(), $alsoList]);
    }

    public function test_a_project_replaces_a_module_rule_only_by_its_exact_owner_id_and_revision(): void
    {
        $module = $this->branchList()->ownedBy(RuleScope::module('acme', '2.0'), 3);
        $exact = $this->branchList()->ownedBy(RuleScope::project(), 1)->replacing(
            new RuleReference(RuleScope::module('acme', '2.0'), 'core.git.branch-list', 3),
        );
        $stale = $this->branchList()->ownedBy(RuleScope::project(), 1)->replacing(
            new RuleReference(RuleScope::module('acme', '2.0'), 'core.git.branch-list', 2),
        );

        $actual = $this->match(ShellRuleRegistry::from([$module, $exact]), 'git branch')->scope->owner;
        $this->assertSame(
            'project',
            $actual,
        );

        $this->expectException(ShellRuleConflict::class);
        ShellRuleRegistry::from([$module, $stale]);
    }

    public function test_a_module_rule_waits_for_review_before_it_matches(): void
    {
        $registry = ShellRuleRegistry::from([$this->branchList()->ownedBy(RuleScope::module('acme', '1.0'), 1)]);

        $this->assertCount(1, $registry->awaitingReview());
        $this->assertSame(UnresolvedType::UnknownProgram, $this->refusal($registry, 'git branch')->type);
    }

    private function branchList(): ShellRule
    {
        return ShellRule::forProgram(
            'core.git.branch-list',
            new ProgramSpelling('git'),
            ['branch'],
            ArgumentGrammar::options(['--list', '--show-current']),
            ShellClassSet::of(ShellClass::Read, ShellClass::VersionControl),
        );
    }

    private function branchDelete(): ShellRule
    {
        return ShellRule::forProgram(
            'core.git.branch-delete',
            new ProgramSpelling('git'),
            ['branch'],
            ArgumentGrammar::optionWithOperands('-D', OperandType::Branch),
            ShellClassSet::of(ShellClass::Read, ShellClass::Delete, ShellClass::VersionControl),
        );
    }

    private function match(ShellRuleRegistry $registry, string $line): ShellRule
    {
        $result = $this->matchingRule($registry, $line);
        $this->assertInstanceOf(ShellRule::class, $result);

        return $result;
    }

    private function refusal(ShellRuleRegistry $registry, string $line): UnresolvedFact
    {
        $result = $this->matchingRule($registry, $line);
        $this->assertInstanceOf(UnresolvedFact::class, $result);

        return $result;
    }

    private function matchingRule(ShellRuleRegistry $registry, string $line): ShellRule|UnresolvedFact
    {
        $container = new Container();
        $container->instance(PipelineRunnerContract::class, new PipelineRunner(new CachedReflectorFactory(), []));
        $container->bind(ReflectorFactory::class, CachedReflectorFactory::class);
        $container->instance(ContainerContract::class, $container);
        $segment = $container->make(TreeParser::class)->parse($line, ShellDialect::Bash)->executableSegments()[0];

        return $registry->match(
            new ProgramIdentity((string) $segment->words[0]->literal(), (string) $segment->words[0]->literal()),
            array_slice($segment->words, 1),
            $segment->id,
        );
    }
}
