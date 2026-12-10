<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use App\Bus\Child;
use App\Bus\Concerns\InteractsWithBus as InteractsWithBusTrait;
use App\Bus\Results\AfterCommit;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\TraitUse;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\AfterCommitByHandScan;
use Tools\Refactoring\PHP\Steps\DropUnusedImports;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what BusInteractionTest and AfterCommitByHandTest find: Child::run and Child::result become $this->child and
 * $this->childResult, an AfterCommit built by hand or a fact's ->afterCommit() becomes $this->afterCommit(...), a job
 * that queues itself after commit is yielded bare, and the class takes the InteractsWithBus trait.
 */
final class InteractsWithBus extends RefactorTool
{
    private const array CHILD_METHODS = [
        'run' => 'child',
        'result' => 'childResult',
    ];

    // ----------[ Steps ]----------

    protected function steps(): array
    {
        return [
            $this->useTheTrait(...),
            DropUnusedImports::class,
        ];
    }

    private function useTheTrait(CodebaseTree $tree): void
    {
        foreach ($tree->files(['Child::', 'AfterCommit', 'afterCommit()']) as $file) {
            $class = $file->nodesOf(Class_::class)[0] ?? null;

            if ($class !== null && ! self::isBusMachinery($class)) {
                $this->rewriteClass($file, $class);
            }
        }
    }

    private function rewriteClass(TreeFile $file, Class_ $class): void
    {
        $usesTrait = false;
        $changed = false;

        foreach (array_reverse(TreeFile::findIn($class->stmts, self::isStaticForm(...))) as $form) {
            if (self::isInStaticMethod($form)) {
                fwrite(STDERR, "{$file->path}: line {$form->getStartLine()} sits in a static method or closure\n");

                continue;
            }

            $replacement = self::replacementOf($form);
            self::replace($form, $replacement);
            $changed = true;
            $usesTrait = $usesTrait || $replacement instanceof MethodCall;
        }

        if (! $changed) {
            return;
        }

        if ($usesTrait) {
            self::addTrait($file, $class);
        }

        $file->markChanged();
    }

    private static function isBusMachinery(Class_ $class): bool
    {
        $name = $class->namespacedName?->toString() ?? '';

        return str_starts_with($name, 'App\\Bus\\Results\\') || $name === Child::class;
    }

    private static function isStaticForm(Node $node): bool
    {
        return self::isChildCall($node) || self::isAfterCommitJob($node) || AfterCommitByHandScan::isByHand($node);
    }

    private static function isChildCall(Node $node): bool
    {
        return $node instanceof StaticCall
            && $node->class instanceof Name
            && CodebaseTree::resolvedNameOf($node->class) === Child::class
            && $node->name instanceof Identifier
            && isset(self::CHILD_METHODS[$node->name->toString()]);
    }

    private static function isAfterCommitJob(Node $node): bool
    {
        return $node instanceof StaticCall
            && $node->class instanceof Name
            && CodebaseTree::resolvedNameOf($node->class) === AfterCommit::class
            && $node->name instanceof Identifier
            && $node->name->toString() === 'job';
    }

    private static function isInStaticMethod(Node $node): bool
    {
        for ($parent = $node->getAttribute('parent'); $parent !== null; $parent = $parent->getAttribute('parent')) {
            $isStaticClosure = ($parent instanceof Closure || $parent instanceof ArrowFunction) && $parent->static;

            if ($isStaticClosure) {
                return true;
            }

            if ($parent instanceof ClassMethod) {
                return $parent->isStatic();
            }
        }

        return false;
    }

    private static function replacementOf(Node $form): Expr
    {
        if ($form instanceof StaticCall && self::isChildCall($form)) {
            return self::callOnThis(self::CHILD_METHODS[$form->name->toString()], $form->args);
        }

        if ($form instanceof MethodCall) {
            return self::callOnThis('afterCommit', [new Arg($form->var)]);
        }

        $arguments = $form instanceof StaticCall || $form instanceof New_ ? $form->args : [];
        $effect = ($arguments[0] ?? null)?->value;

        if ($effect instanceof New_ && self::queuesItselfAfterCommit($effect)) {
            return $effect;
        }

        return self::callOnThis('afterCommit', $arguments);
    }

    /**
     * @param  array<int, Arg|Node\VariadicPlaceholder>  $arguments
     */
    private static function callOnThis(string $method, array $arguments): MethodCall
    {
        return new MethodCall(new Variable('this'), new Identifier($method), $arguments);
    }

    private static function queuesItselfAfterCommit(New_ $job): bool
    {
        $class = $job->class instanceof Name ? CodebaseTree::resolvedNameOf($job->class) : '';

        return $class !== '' && is_subclass_of($class, ShouldQueueAfterCommit::class);
    }

    /**
     * Puts the new node where the old one stood in its parent.
     */
    private static function replace(Node $old, Expr $new): void
    {
        $parent = $old->getAttribute('parent');
        $new->setAttribute('parent', $parent);

        foreach ($parent->getSubNodeNames() as $name) {
            if ($old === $parent->$name) {
                $parent->$name = $new;

                return;
            }

            if (! is_array($parent->$name)) {
                continue;
            }

            $position = array_search($old, $parent->$name, true);

            if ($position !== false) {
                $parent->$name[$position] = $new;

                return;
            }
        }
    }

    /**
     * Gives the class the trait, before its first trait or at the top of its body; nothing when it has it.
     */
    private static function addTrait(TreeFile $file, Class_ $class): void
    {
        $file->import(InteractsWithBusTrait::class);

        $traits = array_values(array_filter($class->stmts, static fn (Node $node) => $node instanceof TraitUse));

        foreach ($traits as $trait) {
            foreach ($trait->traits as $name) {
                if (CodebaseTree::resolvedNameOf($name) === InteractsWithBusTrait::class) {
                    return;
                }
            }
        }

        $use = new TraitUse([new Name('InteractsWithBus')]);

        array_unshift($class->stmts, $use);
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a class that runs children by the static form: its instance methods call the trait's methods and the
     * class takes the trait, a static method keeps the static form, and a class with no child is left alone.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'instance methods call the trait, the class takes it, and a static method keeps the static form',
                        new InteractsWithBus(),
                        ['tests/Fixtures/RefactorTools/InteractsWithBus/Relay.php'],
                    ),
                    new ToolFixtureCase(
                        'a class that runs no child is left alone',
                        new InteractsWithBus(),
                        ['tests/Fixtures/RefactorTools/InteractsWithBus/Calm.php'],
                    ),
                ];
            }
        };
    }
}
