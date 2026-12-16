<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use App\Engine\States\ActorState;
use App\Engine\States\Behaviour;
use Override;
use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/** @extends CodeValidator<string> */
final readonly class StateBehaviourScan extends CodeValidator
{
    /**
     * The fresh declaration.
     */
    public const string FRESH_DECLARATION = 'behaviours must return a list of fresh named behaviours';

    /**
     * The stored receiver.
     */
    public const string STORED_RECEIVER = 'a receiver cannot store a behavior';

    /**
     * The mutable progress.
     */
    public const string MUTABLE_PROGRESS = 'a behavior cannot keep mutable progress';

    /**
     * The finish validation.
     */
    public const string FINISH_VALIDATION = 'only the stack asks a state if it is finished';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'state-behaviours-3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Stmt\Class_::class) as $class) {
            $parent = $class->extends?->toString();

            if ($parent === null) {
                continue;
            }

            $isBehaviour = ParsedFile::matchesType($parent, Behaviour::class);
            $isState = ParsedFile::matchesType($parent, ActorState::class);

            if ($isState || $isBehaviour) {
                array_push($findings, ...$this->participantFindings($class, $isBehaviour));
            }

            $method = $class->getMethod('behaviours');

            if ($isState && $method !== null) {
                array_push($findings, ...$this->declarationFindings($method));
            }
        }

        return $findings;
    }

    /** @return list<string> */
    private function declarationFindings(Stmt\ClassMethod $method): array
    {
        $findings = [];
        $nodes = $method->getStmts() ?? [];
        $assignments = NodeIndex::findInstanceOf($nodes, Expr\Assign::class);

        foreach (NodeIndex::findInstanceOf($nodes, Stmt\Return_::class) as $returned) {
            if (! $this->isList($returned->expr, $assignments)) {
                $findings[] = "{$returned->getStartLine()} ".self::FRESH_DECLARATION;
            }
        }

        return $findings;
    }

    /** @return list<string> */
    private function participantFindings(Stmt\Class_ $class, bool $isBehaviour): array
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

            foreach (NodeIndex::findInstanceOf($method->getStmts() ?? [], Expr\MethodCall::class) as $call) {
                if ($this->validatesStateCompletion($call, $isBehaviour)) {
                    $findings[] = "{$call->getStartLine()} ".self::FINISH_VALIDATION;
                }
            }
        }

        return $findings;
    }

    /**
     * @param  Node  $type
     * @return bool
     */
    private function namesBehaviour(Node $type): bool
    {
        return match (true) {
            $type instanceof Name => ParsedFile::matchesType($type->toString(), Behaviour::class),
            $type instanceof Node\NullableType => $this->namesBehaviour($type->type),
            $type instanceof Node\UnionType => array_any($type->types, $this->namesBehaviour(...)),
            default => false,
        };
    }

    /**
     * @param  Expr\MethodCall  $call
     * @param  bool  $isBehaviour
     * @return bool
     */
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

    /**
     * @param  ArrayItem  $item
     * @return bool
     */
    private function isFreshItem(ArrayItem $item): bool
    {
        return $item->key === null && ! $item->byRef && ! $item->unpack && $this->isFresh($item->value);
    }

    /**
     * @param  Expr  $expression
     * @return bool
     */
    private function isFresh(Expr $expression): bool
    {
        return $expression instanceof Expr\New_
            && $expression->class instanceof Name
            && ParsedFile::extendsType($expression->class->toString(), Behaviour::class);
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                    new FixtureCase('cached instantiation is named and a conditional local list passes', ['tests/Fixtures/StateBehaviours'], [
                        '14 a behavior cannot keep mutable progress',
                        '22 only the stack asks a state if it is finished',
                        '11 a receiver cannot store a behavior',
                        '15 behaviours must return a list of fresh named behaviours',
                    ]),
                ];
            }
        };
    }
}
