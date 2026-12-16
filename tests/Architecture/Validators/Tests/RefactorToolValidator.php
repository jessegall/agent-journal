<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Tests;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\Refactorer;
use Tools\Refactoring\PHP\Support\RefactorStep;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\RefactorToolRegistry;

/**
 * The refactoring tools keep their contract: tools/refactoring holds no PHP file outside PHP/; every class in PHP/Tools
 * is final, extends RefactorTool and is listed in RefactorToolRegistry::ALL; every class in PHP/Steps implements RefactorStep;
 * and no tool or step builds the tree, the committer or the runner, or commits, runs or writes itself.
 *
 * @extends CodeValidator<string>
 */
final readonly class RefactorToolValidator extends CodeValidator
{
    /**
     * The calls only the runner makes: a tool's or step's change reaches the files through them alone.
     */
    private const array RUNNER_CALLS = [
        'commit',
        'writeAll',
        'run',
    ];

    /**
     * The classes only the runner builds.
     */
    /**
     * The tool that records what every tool does to its fixtures: it runs each tool on a tree of its own.
     */
    private const string FIXTURE_RECORDER = 'PHP/Tools/Tests/ToolFixtureRecorder.php';

    /**
     * The runner classes.
     */
    private const array RUNNER_CLASSES = [
        CodebaseTree::class,
        Committer::class,
        Refactorer::class,
    ];

    // ----------[ Rule ]----------

    public function __construct(private string $root = '') {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'refactor-tools:5';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            $this->rootOf().'/tools/refactoring',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $location = substr($file->path, strlen($this->rootOf().'/tools/refactoring/'));

        if (! str_starts_with($location, 'PHP/')) {
            return [
                "{$location} lies outside tools/refactoring/PHP: make it a tool, a step or a support class, or remove it",
            ];
        }

        $classes = array_filter(NodeIndex::findInstanceOf($file->statements, Class_::class), self::isNamed(...));

        if (str_starts_with($location, 'PHP/Tools/')) {
            return array_merge([], ...array_map(fn (Class_ $class) => $this->toolFaultsOf($location, $class), $classes));
        }

        if (str_starts_with($location, 'PHP/Steps/')) {
            return array_merge([], ...array_map(fn (Class_ $class) => $this->stepFaultsOf($location, $class), $classes));
        }

        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Keep each refactoring tool and step on the framework: see .ai/guidelines/refactoring.md.';
    }

    /**
     * @param  string  $location
     * @param  Class_  $class
     * @return list<string>
     */
    private function toolFaultsOf(string $location, Class_ $class): array
    {
        $name = $class->namespacedName?->toString() ?? '';
        $faults = self::runnerFaultsOf($location, $class);

        if ($class->isAbstract()) {
            return $faults;
        }

        if (! $class->isFinal() || ! self::extendsATool($class)) {
            $faults[] = "{$location}: {$name} is no final class that extends RefactorTool";
        }

        if (! in_array($name, RefactorToolRegistry::ALL, true)) {
            $faults[] = "{$location}: {$name} is not listed in RefactorToolRegistry::ALL";
        }

        return $faults;
    }

    /**
     * @param  string  $location
     * @param  Class_  $class
     * @return list<string>
     */
    private function stepFaultsOf(string $location, Class_ $class): array
    {
        $name = $class->namespacedName?->toString() ?? '';
        $contracts = array_map(static fn (Name $contract) => $contract->toString(), $class->implements);
        $faults = self::runnerFaultsOf($location, $class);

        if (! in_array(RefactorStep::class, $contracts, true)) {
            $faults[] = "{$location}: {$name} does not implement RefactorStep";
        }

        return $faults;
    }

    /**
     * Each place the class builds the tree, the committer or the runner, or commits, runs or writes itself.
     *
     * @param  string  $location
     * @param  Class_  $class
     * @return list<string>
     */
    private static function runnerFaultsOf(string $location, Class_ $class): array
    {
        if ($location === self::FIXTURE_RECORDER) {
            return [];
        }

        $faults = [];
        $declared = array_filter($class->stmts, self::isNotTests(...));

        foreach (NodeIndex::find($declared, self::isRunnerUse(...)) as $use) {
            $faults[] = "{$location}:{$use->getStartLine()} does what only the runner does";
        }

        return $faults;
    }

    /**
     * Whether the class extends RefactorTool or an abstract base tool beside the tools.
     */
    private static function extendsATool(Class_ $class): bool
    {
        $parent = $class->extends?->toString() ?? '';

        return $parent === RefactorTool::class || str_starts_with($parent, 'Tools\\Refactoring\\PHP\\Tools\\');
    }

    /**
     * Whether the class has a name: the classes a tool writes inside its tests() have none.
     */
    private static function isNamed(Class_ $class): bool
    {
        return $class->name !== null;
    }

    /**
     * Whether the statement is something other than the tool's own tests() method, which proves the tool and may build
     * its own tree.
     */
    private static function isNotTests(Node $statement): bool
    {
        return ! $statement instanceof ClassMethod || $statement->name->toString() !== 'tests';
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isRunnerUse(Node $node): bool
    {
        if ($node instanceof New_ && $node->class instanceof Name) {
            return in_array($node->class->toString(), self::RUNNER_CLASSES, true);
        }

        return $node instanceof MethodCall && $node->name instanceof Identifier
            && in_array($node->name->toString(), self::RUNNER_CALLS, true);
    }

    /**
     * @return string
     */
    private function rootOf(): string
    {
        if ($this->root === '') {
            return base_path();
        }

        return $this->root;
    }

    // ----------[ Tests ]----------

    /**
     * The refactoring tools keep their framework: nothing loose beside tools/refactoring/PHP, every tool final, on
     * RefactorTool and listed by name, every step a RefactorStep, and no tool or step that commits, runs or writes itself.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('every way out of the framework is found and a kept step passes', ['tests/Fixtures/RefactorToolLayout'], [
                        'PHP/Steps/LooseStep.php: Tests\Fixtures\RefactorToolLayout\tools\refactoring\PHP\Steps\LooseStep does not implement RefactorStep',
                        'PHP/Tools/CommittingTool.php:23 does what only the runner does',
                        'PHP/Tools/CommittingTool.php:23 does what only the runner does',
                        'PHP/Tools/CommittingTool.php: Tests\Fixtures\RefactorToolLayout\tools\refactoring\PHP\Tools\CommittingTool is no final class that extends RefactorTool',
                        'PHP/Tools/CommittingTool.php: Tests\Fixtures\RefactorToolLayout\tools\refactoring\PHP\Tools\CommittingTool is not listed in RefactorToolRegistry::ALL',
                        'PHP/Tools/UnlistedTool.php: Tests\Fixtures\RefactorToolLayout\tools\refactoring\PHP\Tools\UnlistedTool is not listed in RefactorToolRegistry::ALL',
                        'loose-script.php lies outside tools/refactoring/PHP: make it a tool, a step or a support class, or remove it',
                    ], configuredValidator: new RefactorToolValidator(base_path('tests/Fixtures/RefactorToolLayout'))),
                ];
            }

            /**
             * The fixture.
             */
            private const string FIXTURE = 'tests/Fixtures/RefactorToolLayout';

            public function test_every_way_out_of_the_framework_is_found_and_a_kept_step_passes(): void
            {
                $validator = new RefactorToolValidator(base_path(self::FIXTURE));
                $findings = CodeValidatorRegistry::findingsByFile($validator, $this->fixtureFiles());
                $faults = array_merge([], ...array_values($findings));
                $locations = array_map(static fn (string $fault) => explode(' ', $fault, 2)[0], $faults);

                sort($locations);

                $this->assertSame([
                    'PHP/Steps/LooseStep.php:',
                    'PHP/Tools/CommittingTool.php:',
                    'PHP/Tools/CommittingTool.php:',
                    'PHP/Tools/CommittingTool.php:23',
                    'PHP/Tools/CommittingTool.php:23',
                    'PHP/Tools/UnlistedTool.php:',
                    'loose-script.php',
                ], $locations);
            }

            public function test_the_refactoring_tools_keep_their_framework(): void
            {
                $findings = CodeValidatorRegistry::findingsInFolders(RefactorToolValidator::class, [base_path('tools/refactoring')]);

                $this->assertNoResults(array_merge([], ...array_values($findings)));
            }

            /**
             * @return list<string>
             */
            private function fixtureFiles(): array
            {
                $folder = base_path(self::FIXTURE.'/tools/refactoring');

                return [
                    "{$folder}/loose-script.php",
                    "{$folder}/PHP/Tools/UnlistedTool.php",
                    "{$folder}/PHP/Tools/CommittingTool.php",
                    "{$folder}/PHP/Steps/LooseStep.php",
                    "{$folder}/PHP/Steps/KeptStep.php",
                ];
            }
        };
    }
}
