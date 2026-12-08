<?php

declare(strict_types=1);

use App\Bus\Child;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Results\AfterCommit;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use PhpParser\Node;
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
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\RefactoringTool;
use Tools\Refactoring\SourceEdit;

/**
 * Fixes what BusInteractionTest finds: Child::run and Child::result become $this->child and $this->childResult, an
 * AfterCommit built by hand or a fact's ->afterCommit() becomes $this->afterCommit(...), a job that queues itself after
 * commit is yielded bare, and the class takes the InteractsWithBus trait.
 *
 *   php tools/refactoring/interacts-with-bus.php [--apply] <file or folder>...
 */

require __DIR__.'/../../vendor/autoload.php';

final class BusInteractionFixer extends RefactoringTool
{
    private const array CHILD_METHODS = [
        'run' => 'child',
        'result' => 'childResult',
    ];

    protected function editsOf(ParsedFile $file): array
    {
        $class = new NodeFinder()->findFirstInstanceOf($file->statements, Class_::class);

        if ($class === null || $this->isBusMachinery($class)) {
            return [];
        }

        $edits = [];

        foreach (new NodeFinder()->find($class->stmts, $this->isStaticForm(...)) as $form) {
            if ($this->isInStaticMethod($form)) {
                $this->leaveForHand($file, "line {$form->getStartLine()} sits in a static method or closure");

                continue;
            }

            $edits[] = $this->editOf($file, $form);
        }

        if ($edits === []) {
            return [];
        }

        $childImportEdits = $this->unusedImportEdits($file, Child::class, $this->childCalls($class));

        if (! $this->callsTheTrait($edits)) {
            return [
                ...$edits,
                ...$childImportEdits,
            ];
        }

        return [
            ...$edits,
            ...$this->traitEdits($file, $class),
            ...$this->importEdits($file, InteractsWithBus::class),
            ...$childImportEdits,
        ];
    }

    /**
     * Whether an edit calls a method of the trait; a job yielded bare needs none.
     *
     * @param  list<SourceEdit>  $edits
     */
    private function callsTheTrait(array $edits): bool
    {
        return array_any($edits, static fn (SourceEdit $edit) => str_contains($edit->text, '$this->'));
    }

    private function isBusMachinery(Class_ $class): bool
    {
        $name = $class->namespacedName?->toString() ?? '';

        return str_starts_with($name, 'App\\Bus\\Results\\') || $name === Child::class;
    }

    private function isStaticForm(Node $node): bool
    {
        return $this->isChildCall($node) || $this->isAfterCommitByHand($node) || $this->isDeferredByItself($node);
    }

    private function isChildCall(Node $node): bool
    {
        return $node instanceof StaticCall
            && $node->class instanceof Name
            && $node->class->toString() === Child::class
            && $node->name instanceof Identifier
            && isset(self::CHILD_METHODS[$node->name->toString()]);
    }

    private function isAfterCommitByHand(Node $node): bool
    {
        $isJob = $node instanceof StaticCall
            && $node->class instanceof Name
            && $node->class->toString() === AfterCommit::class
            && $node->name instanceof Identifier
            && $node->name->toString() === 'job';
        $isNew = $node instanceof New_ && $node->class instanceof Name && $node->class->toString() === AfterCommit::class;

        return $isJob || $isNew;
    }

    private function isDeferredByItself(Node $node): bool
    {
        $isClassMethodCall = $node instanceof MethodCall && $node->var instanceof Variable && $node->var->name === 'this';

        return $node instanceof MethodCall
            && ! $isClassMethodCall
            && $node->name instanceof Identifier
            && $node->name->toString() === 'afterCommit'
            && $node->getArgs() === [];
    }

    private function isInStaticMethod(Node $node): bool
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

    private function editOf(ParsedFile $file, Node $form): SourceEdit
    {
        if ($form instanceof StaticCall && $this->isChildCall($form)) {
            $method = self::CHILD_METHODS[$form->name->toString()];

            return SourceEdit::between($form->getStartFilePos(), $form->name->getEndFilePos() + 1, "\$this->{$method}");
        }

        if ($form instanceof MethodCall) {
            $deferred = $this->textOf($file, $form->var);

            return SourceEdit::replacing($form, "\$this->afterCommit({$deferred})");
        }

        $effect = $form instanceof StaticCall || $form instanceof New_ ? $form->getArgs()[0]->value : null;

        if ($effect instanceof New_ && $this->queuesItselfAfterCommit($effect)) {
            return SourceEdit::replacing($form, $this->textOf($file, $effect));
        }

        $nameEnd = $form instanceof StaticCall ? $form->name->getEndFilePos() : $form->class->getEndFilePos();

        return SourceEdit::between($form->getStartFilePos(), $nameEnd + 1, '$this->afterCommit');
    }

    private function queuesItselfAfterCommit(New_ $job): bool
    {
        $class = $job->class instanceof Name ? $job->class->toString() : '';

        return $class !== '' && is_subclass_of($class, ShouldQueueAfterCommit::class);
    }

    private function textOf(ParsedFile $file, Node $node): string
    {
        $length = $node->getEndFilePos() - $node->getStartFilePos() + 1;

        return substr($file->code, $node->getStartFilePos(), $length);
    }

    /**
     * The edit that gives the class the trait, before its first trait or at the top of its body; none when it has it.
     *
     * @return list<SourceEdit>
     */
    private function traitEdits(ParsedFile $file, Class_ $class): array
    {
        $traits = array_values(array_filter($class->stmts, static fn (Node $node) => $node instanceof TraitUse));

        foreach ($traits as $trait) {
            foreach ($trait->traits as $name) {
                if ($name->toString() === InteractsWithBus::class) {
                    return [];
                }
            }
        }

        if ($traits !== []) {
            return [SourceEdit::inserting($traits[0]->getStartFilePos(), "use InteractsWithBus;\n    ")];
        }

        $brace = strpos($file->code, '{', $class->name?->getEndFilePos() ?? $class->getStartFilePos());

        return [SourceEdit::inserting((int) $brace + 1, "\n    use InteractsWithBus;\n")];
    }

    /**
     * @return list<Node>
     */
    private function childCalls(Class_ $class): array
    {
        return new NodeFinder()->find($class->stmts, $this->isChildCall(...));
    }
}

exit(new BusInteractionFixer()->run($argv));
