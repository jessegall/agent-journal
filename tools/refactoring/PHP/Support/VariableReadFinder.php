<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\List_;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Param;
use PhpParser\Node\StaticVar;
use PhpParser\Node\Stmt\Catch_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\Global_;
use PhpParser\Node\Stmt\Unset_;

/**
 * Finds the reads of a parameter, a promoted property or a local in its class: its variable in the method's own scope
 * and the property on $this.
 */
final readonly class VariableReadFinder
{
    public function __construct(private TreeVariable $variable) {}

    /**
     * Every read of the value in its class, without the place that declares or first writes it: its variable in the
     * method, and for a promoted property the property on $this in every method.
     *
     * @return list<Expr>
     */
    public function reads(): array
    {
        $isRead = fn (Expr $expression): bool => $expression !== $this->variable->source->var && $this->isRead($expression);

        return TreeFile::findInstancesIn($this->variable->class->stmts, Expr::class, $isRead);
    }

    /**
     * Whether the expression reads the value: its variable in the method, or the promoted property on $this.
     */
    public function isRead(Expr $expression): bool
    {
        return $this->isLocalVariable($expression) || ($this->variable->isPromoted() && $this->isObjectProperty($expression));
    }

    /**
     * Whether the node is the parameter's variable in the method's own scope, not one of a closure that neither takes
     * it along nor shadows it, of a function or of a class inside it.
     */
    public function isLocalVariable(Node $node): bool
    {
        if (! $node instanceof Variable || $node->name !== $this->variable->name()) {
            return false;
        }

        $scope = $node->getAttribute('parent');

        while ($scope instanceof Node && $scope !== $this->variable->method) {
            if ($this->hidesVariable($scope, $node)) {
                return false;
            }

            $scope = $scope->getAttribute('parent');
        }

        return $scope === $this->variable->method;
    }

    /**
     * Whether the scope holds a variable of the same name that is not the parameter: a class or a function inside the
     * method, a closure or arrow function with a parameter of that name, or a closure that does not take it along.
     */
    private function hidesVariable(Node $scope, Variable $variable): bool
    {
        if ($scope instanceof ClassLike || $scope instanceof Function_) {
            return true;
        }

        $isFunction = $scope instanceof Closure || $scope instanceof ArrowFunction;

        if ($isFunction && $this->shadows($scope)) {
            return true;
        }

        return $scope instanceof Closure && ! $this->takesAlong($scope, $variable);
    }

    /**
     * Whether the closure or arrow function has a parameter of the value's name.
     */
    private function shadows(Closure|ArrowFunction $function): bool
    {
        return array_any($function->params, $this->isNamedParameter(...));
    }

    /**
     * Whether the parameter has the value's name.
     */
    private function isNamedParameter(Param $parameter): bool
    {
        return $parameter->var instanceof Variable && $parameter->var->name === $this->variable->name();
    }

    /**
     * Whether the closure takes the value along, or the variable is the one its use clause names.
     */
    private function takesAlong(Closure $closure, Variable $variable): bool
    {
        foreach ($closure->uses as $use) {
            if ($use->var === $variable || $use->var->name === $this->variable->name()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the node reads the promoted property on $this of the class itself, not of a class inside it.
     */
    public function isObjectProperty(Node $node): bool
    {
        $isFetch = $node instanceof PropertyFetch || $node instanceof NullsafePropertyFetch;

        if (! $isFetch || ! $node->name instanceof Identifier || $node->name->toString() !== $this->variable->name()) {
            return false;
        }

        return $node->var instanceof Variable && $node->var->name === 'this' && TreeMethod::classOf($node) === $this->variable->class;
    }

    /**
     * Whether the read is the variable or the property that is assigned, referenced or bound: by a loop, a list, an
     * unset, a static or global statement or a catch.
     */
    public static function isWritten(Expr $read, Node|null $parent = null): bool
    {
        $isAssigned = ($parent instanceof Assign || $parent instanceof AssignOp) && $parent->var === $read;

        $isBound = $parent instanceof AssignRef || $parent instanceof Foreach_ || $parent instanceof Unset_
            || $parent instanceof StaticVar || $parent instanceof Global_ || $parent instanceof Catch_;

        return $isAssigned || $isBound || ($parent instanceof ArrayItem && self::isDestructured($parent));
    }

    /**
     * Whether the item stands in a list that a value is taken apart into, by an assignment or a loop.
     */
    private static function isDestructured(ArrayItem $item): bool
    {
        $list = $item;
        $parent = $item->getAttribute('parent');

        while ($parent instanceof Array_ || $parent instanceof List_ || $parent instanceof ArrayItem) {
            $list = $parent;
            $parent = $parent->getAttribute('parent');
        }

        $isAssignedList = $parent instanceof Assign && $parent->var === $list;

        return $isAssignedList || ($parent instanceof Foreach_ && $parent->expr !== $list);
    }
}
