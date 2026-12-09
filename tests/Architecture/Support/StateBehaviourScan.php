<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\States\AgentState;
use App\States\Behaviors\Behaviour;
use App\Support\Reflection\Reflector;
use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/** @implements FileScan<string> */
final class StateBehaviourScan implements FileScan
{
    public const string FRESH_DECLARATION = 'behaviours must return a list of fresh named behaviours';

    public const string STORED_RECEIVER = 'a receiver cannot store a behavior';

    public const string MUTABLE_PROGRESS = 'a behavior cannot keep mutable progress';

    public const string FINISH_VALIDATION = 'only the stack asks a state if it is finished';

    public function key(): string
    {
        return 'state-behaviours-3';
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

            $isBehaviour = Reflector::matchesType($parent, Behaviour::class);
            $isState = Reflector::matchesType($parent, AgentState::class);

            if ($isState || $isBehaviour) {
                array_push($findings, ...$this->participantFindings($class, $finder, $isBehaviour));
            }

            $method = $class->getMethod('behaviours');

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
    private function participantFindings(Stmt\Class_ $class, NodeFinder $finder, bool $isBehaviour): array
    {
        $findings = [];

        foreach ($class->getProperties() as $property) {
            if ($isBehaviour && ! $property->isReadonly()) {
                $findings[] = "{$property->getStartLine()} ".self::MUTABLE_PROGRESS;
            }

            if ($property->type !== null && $this->namesBehaviour($property->type)) {
                $findings[] = "{$property->getStartLine()} ".self::STORED_RECEIVER;
            }
        }

        foreach ($class->getMethods() as $method) {
            foreach ($method->params as $parameter) {
                if ($isBehaviour && $parameter->isPromoted() && ! $parameter->isReadonly()) {
                    $findings[] = "{$parameter->getStartLine()} ".self::MUTABLE_PROGRESS;
                }
            }

            foreach ($finder->findInstanceOf($method->getStmts() ?? [], Expr\MethodCall::class) as $call) {
                if ($this->validatesStateCompletion($call, $isBehaviour)) {
                    $findings[] = "{$call->getStartLine()} ".self::FINISH_VALIDATION;
                }
            }
        }

        return $findings;
    }

    private function namesBehaviour(Node $type): bool
    {
        return match (true) {
            $type instanceof Name => Reflector::matchesType($type->toString(), Behaviour::class),
            $type instanceof Node\NullableType => $this->namesBehaviour($type->type),
            $type instanceof Node\UnionType => array_any($type->types, $this->namesBehaviour(...)),
            default => false,
        };
    }

    private function validatesStateCompletion(Expr\MethodCall $call, bool $isBehaviour): bool
    {
        if (! $call->name instanceof Identifier || strtolower($call->name->toString()) !== 'isfinished') {
            return false;
        }

        $receiver = $call->var;

        if ($isBehaviour && $receiver instanceof Expr\PropertyFetch) {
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
            && Reflector::extendsType($expression->class->toString(), Behaviour::class);
    }
}
