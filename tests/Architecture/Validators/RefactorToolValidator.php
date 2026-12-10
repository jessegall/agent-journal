<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\Refactorer;
use Tools\Refactoring\PHP\Support\RefactorStep;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\RefactorTools;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The refactoring tools keep their contract: tools/refactoring holds no PHP file outside PHP/; every class in PHP/Tools
 * is final, extends RefactorTool and is listed in RefactorTools::ALL; every class in PHP/Steps implements RefactorStep;
 * and no tool or step builds the tree, the committer or the runner, or commits, runs or writes itself.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class RefactorToolValidator extends ArchitectureValidator
{
    /**
     * The calls only the runner makes: a tool's or step's change reaches the files through them alone.
     */
    private const array RUNNER_CALLS = ['commit', 'writeAll', 'run'];

    /**
     * The classes only the runner builds.
     */
    private const array RUNNER_CLASSES = [CodebaseTree::class, Committer::class, Refactorer::class];

    public function __construct(private string $root = '') {}

    public function key(): string
    {
        return 'refactor-tools:1';
    }

    public function paths(): array
    {
        return [$this->rootOf().'/tools/refactoring'];
    }

    public function collect(ParsedFile $file): array
    {
        $place = substr($file->path, strlen($this->rootOf().'/tools/refactoring/'));

        if (! str_starts_with($place, 'PHP/')) {
            return ["{$place} lies outside tools/refactoring/PHP: make it a tool, a step or a support class, or remove it"];
        }

        $classes = NodeIndex::findInstanceOf($file->statements, Class_::class);

        if (str_starts_with($place, 'PHP/Tools/')) {
            return array_merge([], ...array_map(fn (Class_ $class) => $this->toolFaultsOf($place, $class), $classes));
        }

        if (str_starts_with($place, 'PHP/Steps/')) {
            return array_merge([], ...array_map(fn (Class_ $class) => $this->stepFaultsOf($place, $class), $classes));
        }

        return [];
    }

    public function message(): string
    {
        return 'Keep each refactoring tool and step on the framework: see .ai/guidelines/refactoring.md.';
    }

    /**
     * @return list<string>
     */
    private function toolFaultsOf(string $place, Class_ $class): array
    {
        $name = $class->namespacedName?->toString() ?? '';
        $faults = self::runnerFaultsOf($place, $class);

        if (! $class->isFinal() || $class->extends?->toString() !== RefactorTool::class) {
            $faults[] = "{$place}: {$name} is no final class that extends RefactorTool";
        }

        if (! in_array($name, RefactorTools::ALL, true)) {
            $faults[] = "{$place}: {$name} is not listed in RefactorTools::ALL";
        }

        return $faults;
    }

    /**
     * @return list<string>
     */
    private function stepFaultsOf(string $place, Class_ $class): array
    {
        $name = $class->namespacedName?->toString() ?? '';
        $contracts = array_map(static fn (Name $contract) => $contract->toString(), $class->implements);
        $faults = self::runnerFaultsOf($place, $class);

        if (! in_array(RefactorStep::class, $contracts, true)) {
            $faults[] = "{$place}: {$name} does not implement RefactorStep";
        }

        return $faults;
    }

    /**
     * Each place the class builds the tree, the committer or the runner, or commits, runs or writes itself.
     *
     * @return list<string>
     */
    private static function runnerFaultsOf(string $place, Class_ $class): array
    {
        $faults = [];

        foreach (NodeIndex::find($class->stmts, self::isRunnerUse(...)) as $use) {
            $faults[] = "{$place}:{$use->getStartLine()} does what only the runner does";
        }

        return $faults;
    }

    private static function isRunnerUse(Node $node): bool
    {
        if ($node instanceof New_ && $node->class instanceof Name) {
            return in_array($node->class->toString(), self::RUNNER_CLASSES, true);
        }

        return $node instanceof MethodCall && $node->name instanceof Identifier
            && in_array($node->name->toString(), self::RUNNER_CALLS, true);
    }

    private function rootOf(): string
    {
        return $this->root === '' ? base_path() : $this->root;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('the refactoring tools keep their framework', ['tests/Fixtures/RefactorToolLayout'], ['actorToolLayout/tools/refactoring/PHP/Steps/KeptStep.php lies outside tools/refactoring/PHP: make it a tool, a step or a support class, or remove it', 'actorToolLayout/tools/refactoring/PHP/Steps/LooseStep.php lies outside tools/refactoring/PHP: make it a tool, a step or a support class, or remove it', 'actorToolLayout/tools/refactoring/PHP/Tools/CommittingTool.php lies outside tools/refactoring/PHP: make it a tool, a step or a support class, or remove it', 'actorToolLayout/tools/refactoring/PHP/Tools/UnlistedTool.php lies outside tools/refactoring/PHP: make it a tool, a step or a support class, or remove it', 'actorToolLayout/tools/refactoring/loose-script.php lies outside tools/refactoring/PHP: make it a tool, a step or a support class, or remove it']), new FixtureCase('every way out of the framework is found and a kept step passes', ['tests/Fixtures/RefactorToolLayout'], ['PHP/Steps/LooseStep.php: Tests\Fixtures\RefactorToolLayout\tools\refactoring\PHP\Steps\LooseStep does not implement RefactorStep', 'PHP/Tools/CommittingTool.php:23 does what only the runner does', 'PHP/Tools/CommittingTool.php:23 does what only the runner does', 'PHP/Tools/CommittingTool.php: Tests\Fixtures\RefactorToolLayout\tools\refactoring\PHP\Tools\CommittingTool is no final class that extends RefactorTool', 'PHP/Tools/CommittingTool.php: Tests\Fixtures\RefactorToolLayout\tools\refactoring\PHP\Tools\CommittingTool is not listed in RefactorTools::ALL', 'PHP/Tools/UnlistedTool.php: Tests\Fixtures\RefactorToolLayout\tools\refactoring\PHP\Tools\UnlistedTool is not listed in RefactorTools::ALL', 'loose-script.php lies outside tools/refactoring/PHP: make it a tool, a step or a support class, or remove it'], judge: new RefactorToolValidator(base_path('tests/Fixtures/RefactorToolLayout')))];
    }
}
