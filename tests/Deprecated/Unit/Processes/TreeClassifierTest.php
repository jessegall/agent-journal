<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Processes;

use App\Deprecated\Bus\Classification\CommandClassifier;
use App\Deprecated\Bus\Classification\RedirectFact;
use App\Deprecated\Bus\Contracts\PipelineRunner as PipelineRunnerContract;
use App\Deprecated\Bus\Pipelines\Support\PipelineRunner;
use App\Deprecated\Processes\Dtos\ExecutionContext;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Shell\Data\ArgumentGrammar;
use App\Deprecated\Shell\Data\ProgramSpelling;
use App\Deprecated\Shell\Data\ShellClassSet;
use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\Dtos\Classification;
use App\Deprecated\Shell\Dtos\UnresolvedFact;
use App\Deprecated\Shell\Enums\OperandType;
use App\Deprecated\Shell\Enums\ShellClass;
use App\Deprecated\Shell\Enums\UnresolvedType;
use App\Deprecated\Shell\PackageScriptFinder;
use App\Deprecated\Shell\ProgramClassifierRegistry;
use App\Deprecated\Shell\ProgramNameNormalizer;
use App\Deprecated\Shell\Rules\BuiltIn\WrapperShellRuleSet;
use App\Deprecated\Shell\ShellRuleRegistry;
use App\Engine\Reflection\CachedReflectorFactory;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Deprecated\Support\Syntax\TreeParser;
use Illuminate\Container\Container;
use Illuminate\Contracts\Container\Container as ContainerContract;
use Tests\Deprecated\Support\TestText;
use Tests\Deprecated\TestCase;

/**
 * The tree classifier gives every segment its declared classes, every redirect and background job its own fact, and
 * reports what it cannot place.
 */
final class TreeClassifierTest extends TestCase
{
    public function test_a_plain_read_needs_read_only(): void
    {
        $classification = $this->classify('cat a');

        $this->assertSame([ShellClass::Read], $classification->requiredClasses()->classes);
        $this->assertTrue($classification->isKnown());
    }

    public function test_a_redirect_adds_its_write_on_the_command_that_holds_it(): void
    {
        $classification = $this->classify('cat a > b');
        $cat = $classification->tree->executableSegments()[0];

        $this->assertSame([ShellClass::Read, ShellClass::Write], $classification->requiredClasses()->classes);
        $this->assertSame($cat->id, $classification->syntaxFacts[0]->node);
        $this->assertSame([ShellClass::Write], $this->classify('> out.log')->requiredClasses()->classes);
        $this->assertSame([ShellClass::Read], $this->classify('cat a > /dev/null 2>&1')->requiredClasses()->classes);
    }

    public function test_a_chain_and_a_substitution_need_every_childs_classes(): void
    {
        $this->assertSame(
            [ShellClass::Read, ShellClass::Delete],
            $this->classify('cat a && rm a')->requiredClasses()->classes,
        );

        $substituted = $this->classify('echo "$(rm a)"');
        $this->assertTrue($substituted->requiredClasses()->contains(ShellClass::Delete));
    }

    public function test_a_quoted_here_document_runs_nothing_and_an_unquoted_one_runs_its_substitution(): void
    {
        $quoted = $this->classify(<<<'TEXT'
        cat <<'EOF'
        $(rm a)
        EOF
        TEXT);
        $unquoted = $this->classify(<<<'TEXT'
        cat <<EOF
        $(rm a)
        EOF
        TEXT);

        $this->assertFalse($quoted->requiredClasses()->contains(ShellClass::Delete));
        $this->assertTrue($unquoted->requiredClasses()->contains(ShellClass::Delete));
    }

    public function test_an_undeclared_program_is_unknown_and_names_itself(): void
    {
        $classification = $this->classify('acme verify');
        $unknown = $classification->unresolved()[0];

        $this->assertFalse($classification->isKnown());
        $this->assertSame(UnresolvedType::UnknownProgram, $unknown->type);
        $this->assertStringContainsString('acme', TestText::words($unknown->reason));
    }

    public function test_background_jobs_path_changes_shells_and_unreadable_lines(): void
    {
        $this->assertTrue($this->classify('cat a &')->requiredClasses()->contains(ShellClass::ProcessControl));
        $this->assertSame(UnresolvedType::UnresolvedExecutable, $this->firstUnresolved('PATH=/tmp cat a')->type);
        $this->assertTrue($this->classify('LANG=C cat a')->isKnown());
        $this->assertSame(UnresolvedType::InterpretedSource, $this->firstUnresolved(<<<'TEXT2'
        sh <<'TEXT'
        rm a
        TEXT
        TEXT2)->type);
        $this->assertSame(UnresolvedType::UnsupportedSyntax, $this->firstUnresolved('cat "open')->type);
        $this->assertSame(
            UnresolvedType::UnsupportedSyntax,
            $this->firstUnresolved('for f in a; do rm $f; done')->type,
        );
        $this->assertSame(UnresolvedType::DynamicWord, $this->firstUnresolved('cat a > $OUT')->type);
        $this->assertTrue(
            $this->classify('cat a > /dev/tcp/example.com/80')->requiredClasses()->contains(ShellClass::Network),
        );
    }

    public function test_wrappers_expose_their_child_and_keep_their_classes(): void
    {
        $this->assertSame([ShellClass::Read], $this->classify('env -- cat a')->requiredClasses()->classes);
        $this->assertSame(
            [ShellClass::Read, ShellClass::PrivilegeChange],
            $this->classify('sudo cat a')->requiredClasses()->classes,
        );
        $this->assertSame(
            [ShellClass::Read, ShellClass::ProcessControl],
            $this->classify('timeout 10 cat a')->requiredClasses()->classes,
        );
        $this->assertSame(
            [ShellClass::Read, ShellClass::Delete],
            $this->classify('find . -exec rm -- {} +')->requiredClasses()->classes,
        );
        $this->assertSame([ShellClass::Delete], $this->classify('xargs -0 rm --')->requiredClasses()->classes);
        $this->assertSame(UnresolvedType::UnknownWrapperOption, $this->firstUnresolved('env --frobnicate cat a')->type);
        $this->assertSame(UnresolvedType::UnresolvedExecutable, $this->firstUnresolved('env PATH=/tmp cat a')->type);
        $this->assertSame(UnresolvedType::InterpretedSource, $this->firstUnresolved("xargs sh -c 'rm \$1'")->type);
        $this->assertSame(UnresolvedType::InterpretedSource, $this->firstUnresolved('source ./setup.sh')->type);
    }

    public function test_a_literal_shell_source_is_read_and_classified_like_the_line(): void
    {
        $classification = $this->classify("sh -c 'cat a; rm a'");

        $this->assertSame([ShellClass::Read, ShellClass::Delete], $classification->requiredClasses()->classes);
        $this->assertTrue($classification->isKnown());
        $this->assertSame(UnresolvedType::UnknownProgram, $this->firstUnresolved("bash -c 'acme verify'")->type);
        $this->assertSame(UnresolvedType::DynamicWord, $this->firstUnresolved('bash -c "$SCRIPT"')->type);
    }

    private function firstUnresolved(string $line): UnresolvedFact
    {
        return $this->classify($line)->unresolved()[0];
    }

    private function classify(string $line): Classification
    {
        $container = new Container();
        $container->instance(PipelineRunnerContract::class, new PipelineRunner(new CachedReflectorFactory(), []));
        $container->bind(ReflectorFactory::class, CachedReflectorFactory::class);
        $container->instance(ContainerContract::class, $container);
        $parser = $container->make(TreeParser::class);
        $tree = $parser->parse($line, ShellDialect::Bash);
        $rules = ShellRuleRegistry::from([
            ShellRule::forProgram(
                'core.cat',
                new ProgramSpelling('cat'),
                [],
                ArgumentGrammar::operands(OperandType::Path)->repeating(),
                ShellClassSet::of(ShellClass::Read),
            ),
            ShellRule::forProgram(
                'core.rm',
                new ProgramSpelling('rm'),
                [],
                ArgumentGrammar::operands(OperandType::Path)->repeating()->endingOptionsAtDoubleDash(),
                ShellClassSet::of(ShellClass::Delete),
            ),
            ShellRule::forProgram(
                'core.echo',
                new ProgramSpelling('echo'),
                [],
                ArgumentGrammar::operands(OperandType::Text)->repeating(),
                ShellClassSet::none(),
            ),
        ]);

        return new CommandClassifier(
            $rules,
            new ProgramNameNormalizer(),
            new RedirectFact(),
            new WrapperShellRuleSet(),
            $parser,
            new ProgramClassifierRegistry(),
            new PackageScriptFinder(),
        )->classify($tree, new ExecutionContext(ShellDialect::Bash, '/work', '/work'));
    }
}
