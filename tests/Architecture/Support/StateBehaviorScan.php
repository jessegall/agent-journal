<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\States\AgentState;
use App\States\Behaviors\Behavior;
use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;

/** @implements FileScan<string> */
final class StateBehaviorScan implements FileScan
{
    public const string FRESH_DECLARATION = 'behaviors must return a list of fresh named behaviors';

    public const string STORED_RECEIVER = 'a receiver cannot store a behavior';

    public const string MUTABLE_PROGRESS = 'a behavior cannot keep mutable progress';

    public const string FINISH_CHECK = 'only the stack asks a state if it is finished';

    public function key(): string
    {
        return 'state-behaviors-2';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $findings = [];

        foreach ($finder->findInstanceOf($file->statements, Stmt\Class_::class) as $class) {
            $parent = $class->extends?->toString();

            if ($parent === null) {
                continue;
            }

            $isBehavior = is_a($parent, Behavior::class, true);
            $isState = is_a($parent, AgentState::class, true);

            if ($isState || $isBehavior) {
                array_push($findings, ...$this->participantFindings($class, $finder, $isBehavior));
            }

            $method = $class->getMethod('behaviors');

            if ($isState && $method !== null) {
                array_push($findings, ...$this->declarationFindings($method, $finder));
            }
        }

        return $findings;
    }

    /** @return list<string> */
    private function declarationFindings(Stmt\ClassMethod $method, NodeFinder $finder): array
    {
        $findings = [];
        $nodes = $method->getStmts() ?? [];
        $assignments = $finder->findInstanceOf($nodes, Expr\Assign::class);

        foreach ($finder->findInstanceOf($nodes, Stmt\Return_::class) as $returned) {
            if (! $this->isList($returned->expr, $assignments)) {
                $findings[] = "{$returned->getStartLine()} ".self::FRESH_DECLARATION;
            }
        }

        return $findings;
    }

    /** @return list<string> */
    private function participantFindings(Stmt\Class_ $class, NodeFinder $finder, bool $isBehavior): array
    {
        $findings = [];

        foreach ($class->getProperties() as $property) {
            if ($isBehavior && ! $property->isReadonly()) {
                $findings[] = "{$property->getStartLine()} ".self::MUTABLE_PROGRESS;
            }

            if ($property->type !== null && $this->namesBehavior($property->type)) {
                $findings[] = "{$property->getStartLine()} ".self::STORED_RECEIVER;
            }
        }

        foreach ($class->getMethods() as $method) {
            foreach ($method->params as $parameter) {
                if ($isBehavior && $parameter->isPromoted() && ! $parameter->isReadonly()) {
                    $findings[] = "{$parameter->getStartLine()} ".self::MUTABLE_PROGRESS;
                }
            }

            foreach ($finder->findInstanceOf($method->getStmts() ?? [], Expr\MethodCall::class) as $call) {
                if ($this->checksStateCompletion($call, $isBehavior)) {
                    $findings[] = "{$call->getStartLine()} ".self::FINISH_CHECK;
                }
            }
        }

        return $findings;
    }

    private function namesBehavior(Node $type): bool
    {
        return match (true) {
            $type instanceof Name => is_a($type->toString(), Behavior::class, true),
            $type instanceof Node\NullableType => $this->namesBehavior($type->type),
            $type instanceof Node\UnionType => array_any($type->types, $this->namesBehavior(...)),
            default => false,
        };
    }

    private function checksStateCompletion(Expr\MethodCall $call, bool $isBehavior): bool
    {
        if (! $call->name instanceof Identifier || strtolower($call->name->toString()) !== 'isfinished') {
            return false;
        }

        $receiver = $call->var;

        if ($isBehavior && $receiver instanceof Expr\PropertyFetch) {
            $receiver = $receiver->var;
        }

        return $receiver instanceof Expr\Variable && $receiver->name === 'this';
    }

    /** @param array<Expr\Assign> $assignments */
    private function isList(Expr|null $expression, array $assignments): bool
    {
        if ($expression instanceof Expr\Array_) {
            return array_all($expression->items, $this->isFreshItem(...));
        }

        if ($expression instanceof Expr\Ternary) {
            return $this->isList($expression->if, $assignments) && $this->isList($expression->else, $assignments);
        }

        if (! $expression instanceof Expr\Variable || ! is_string($expression->name)) {
            return false;
        }

        return $this->isLocalList($expression->name, $assignments);
    }

    /** @param array<Expr\Assign> $assignments */
    private function isLocalList(string $local, array $assignments): bool
    {
        $initialized = false;

        foreach ($assignments as $assignment) {
            $destination = $assignment->var;

            if ($destination instanceof Expr\Variable && $destination->name === $local) {
                if (! $this->isList($assignment->expr, [])) {
                    return false;
                }

                $initialized = true;
            }

            if ($destination instanceof Expr\ArrayDimFetch
                && $destination->var instanceof Expr\Variable
                && $destination->var->name === $local
                && ($destination->dim !== null || ! $this->isFresh($assignment->expr))) {
                return false;
            }
        }

        return $initialized;
    }

    private function isFreshItem(ArrayItem $item): bool
    {
        return $item->key === null && ! $item->byRef && ! $item->unpack && $this->isFresh($item->value);
    }

    private function isFresh(Expr $expression): bool
    {
        return $expression instanceof Expr\New_
            && $expression->class instanceof Name
            && is_subclass_of($expression->class->toString(), Behavior::class);
    }
}
