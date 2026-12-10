<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The writes of an assignment's holder and record fields in a file that names its model, and the assignment writers
 * a state names, each with its line.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class AssignmentWriteScan extends ArchitectureValidator
{
    public const array MODELS = [
        'App\\Records\\Models\\AssignmentRecord',
    ];

    /**
     * The assignment code a state never reaches: the contracts of assignments and the base of their commands.
     */
    private const string ASSIGNMENT_CONTRACTS = 'App\\Assignments\\Contracts\\';

    private const array WRITERS = ['App\\Assignments\\Commands\\Support\\AssignmentCommandHandler'];

    /**
     * The fields only the models and their writers set.
     */
    public const array FIELDS = [
        'record_type', 'record_id', 'holder_type', 'holder_id',
    ];

    /**
     * The calls that set fields from an array or by name.
     */
    private const array SETTERS = ['update', 'fill', 'forceFill', 'setAttribute', 'setRawAttributes', 'create'];

    public function key(): string
    {
        return 'assignment-writes-3';
    }

    public function collect(ParsedFile $file): array
    {
        $results = [];
        $isState = NodeIndex::findFirst(
            $file->statements,
            fn (Node $node) => $node instanceof Stmt\Class_ && $node->extends?->toString() === StateEffectScan::STATE,
        ) !== null;

        if ($isState) {
            foreach (NodeIndex::find($file->statements, fn (Node $node) => self::isAssignmentType($node)) as $name) {
                /** @var Node\Name $name */
                $results[] = $name->getStartLine().' state names '.$name->toString();
            }
        }

        $namesModel = NodeIndex::findFirst(
            $file->statements,
            fn (Node $node) => $node instanceof Node\Name && in_array($node->toString(), self::MODELS, true),
        ) !== null;

        if (! $namesModel) {
            return $results;
        }

        foreach (NodeIndex::find($file->statements, fn (Node $node) => self::writesField($node)) as $write) {
            $results[] = $write->getStartLine().' writes '.self::fieldOf($write);
        }

        return $results;
    }

    private static function isAssignmentType(Node $node): bool
    {
        return $node instanceof Node\Name && self::isAssignmentClass($node->toString())
            && ! $node->getAttribute('parent') instanceof Node\UseItem;
    }

    private static function writesField(Node $node): bool
    {
        if ($node instanceof Expr\Assign && $node->var instanceof Expr\PropertyFetch) {
            return $node->var->name instanceof Node\Identifier && in_array(self::identifier($node->var->name), self::FIELDS, true);
        }

        if (! $node instanceof Expr\ArrayItem || ! $node->key instanceof String_) {
            return false;
        }

        $call = $node->getAttribute('parent')?->getAttribute('parent')?->getAttribute('parent');

        return in_array($node->key->value, self::FIELDS, true)
            && ($call instanceof Expr\MethodCall || $call instanceof Expr\StaticCall)
            && $call->name instanceof Node\Identifier && in_array(self::identifier($call->name), self::SETTERS, true);
    }

    private static function fieldOf(Node $write): string
    {
        if ($write instanceof Expr\Assign && $write->var instanceof Expr\PropertyFetch) {
            return self::identifier($write->var->name);
        }

        /** @var Expr\ArrayItem $write */
        /** @var String_ $key */
        $key = $write->key;

        return $key->value;
    }

    private static function identifier(Expr|Node\Identifier $name): string
    {
        return $name instanceof Node\Identifier ? $name->toString() : '';
    }

    private static function isAssignmentClass(string $name): bool
    {
        return str_starts_with($name, self::ASSIGNMENT_CONTRACTS)
            || in_array($name, [...self::MODELS, ...self::WRITERS], true);
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('only the assignment model writes holders', ['tests/Fixtures/Assignments/WriteBoundary'], ['15 state names App\Assignments\Contracts\AssignmentStorage', '17 writes holder_id']), new FixtureCase('a listener writing a holder and a state reaching a writer are named', ['tests/Fixtures/Assignments/WriteBoundary'], ['15 state names App\Assignments\Contracts\AssignmentStorage', '17 writes holder_id'])];
    }
}
