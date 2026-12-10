<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The named constructors of a file's classes that may make no row: one that can give back null, an option or a yes or
 * no, one that inserts only when the key is free, and one that reads the table before it makes the row.
 *
 * @phpstan-type ConstructorFault array{line: int, class: string, method: string, fault: string}
 *
 * @extends ArchitectureValidator<ConstructorFault>
 */
final readonly class ConstructorShapeScan extends ArchitectureValidator
{
    public const string GIVES_BACK_NOTHING = 'can give back no row';

    public const string INSERTS_IF_ABSENT = 'inserts only when its key is free';

    public const string READS_FIRST = 'reads its table before it makes the row';

    /**
     * Return types that let a constructor give back something other than the row it made.
     */
    private const array EMPTY_RESULTS = ['null', 'bool', 'Option', 'PhpOption\Option'];

    /**
     * Static calls that read the table, or make a row only when none is found.
     */
    private const array READS = ['query', 'firstOrCreate', 'firstOrNew', 'updateOrCreate'];

    public function key(): string
    {
        return 'constructor-shapes-2';
    }

    /**
     * @return list<ConstructorFault>
     */
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Stmt\Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            foreach ($class->getMethods() as $method) {
                if (self::isConstructor($method, $name)) {
                    array_push($faults, ...self::faultsOf($method, $name));
                }
            }
        }

        return $faults;
    }

    /**
     * Whether the method is a public static method that makes a row of its own class: it holds new self, new static,
     * a new of the class, or a static call that makes the row.
     */
    private static function isConstructor(Stmt\ClassMethod $method, string $class): bool
    {
        if (! $method->isPublic() || ! $method->isStatic()) {
            return false;
        }

        $makes = NodeIndex::findFirst($method->stmts ?? [], fn (Node $node) => self::makesRecordOfClass($node, $class));

        return $makes !== null;
    }

    private static function makesRecordOfClass(Node $node, string $class): bool
    {
        $isNewOfClass = $node instanceof Expr\New_
            && $node->class instanceof Node\Name
            && in_array($node->class->toString(), ['self', 'static', $class], true);
        $isMakingRead = self::isStaticReadOfClass($node) && $node instanceof Expr\StaticCall && $node->name instanceof Node\Identifier
            && $node->name->toString() !== 'query';

        return $isNewOfClass || $isMakingRead || self::isInsertIfAbsent($node);
    }

    /**
     * @return list<ConstructorFault>
     */
    private static function faultsOf(Stmt\ClassMethod $method, string $class): array
    {
        $faults = [];
        $empty = array_intersect(self::EMPTY_RESULTS, self::typeNamesOf($method->returnType));
        $isNullable = $method->returnType instanceof Node\NullableType;

        if ($empty !== [] || $isNullable) {
            $faults[] = self::faultAt($method, $class, $method, self::GIVES_BACK_NOTHING);
        }

        foreach (self::insertIfAbsentCallsIn($method) as $call) {
            $faults[] = self::faultAt($call, $class, $method, self::INSERTS_IF_ABSENT);
        }

        foreach (NodeIndex::find($method->stmts ?? [], self::isStaticReadOfClass(...)) as $read) {
            $faults[] = self::faultAt($read, $class, $method, self::READS_FIRST);
        }

        return $faults;
    }

    /**
     * @return list<Expr\MethodCall>
     */
    private static function insertIfAbsentCallsIn(Stmt\ClassMethod $method): array
    {
        /** @var list<Expr\MethodCall> $calls */
        $calls = NodeIndex::find($method->stmts ?? [], self::isInsertIfAbsent(...));

        return $calls;
    }

    private static function isInsertIfAbsent(Node $node): bool
    {
        return $node instanceof Expr\MethodCall
            && $node->name instanceof Node\Identifier
            && $node->name->toString() === 'insertIfAbsent';
    }

    /**
     * Whether the node is a static read of the class's own table: self::query(), static::firstOrCreate() and the like.
     */
    private static function isStaticReadOfClass(Node $node): bool
    {
        return $node instanceof Expr\StaticCall
            && $node->class instanceof Node\Name
            && $node->class->isSpecialClassName()
            && $node->name instanceof Node\Identifier
            && in_array($node->name->toString(), self::READS, true);
    }

    /**
     * The class names a declared type is made of, with null for a nullable one.
     *
     * @return list<string>
     */
    private static function typeNamesOf(Node|null $type = null): array
    {
        return match (true) {
            $type instanceof Node\NullableType => ['null', ...self::typeNamesOf($type->type)],
            $type instanceof Node\UnionType, $type instanceof Node\IntersectionType => array_merge(
                ...array_map(self::typeNamesOf(...), $type->types),
            ),
            $type instanceof Node\Name, $type instanceof Node\Identifier => [$type->toString()],
            default => [],
        };
    }

    /**
     * @return ConstructorFault
     */
    private static function faultAt(Node $node, string $class, Stmt\ClassMethod $method, string $fault): array
    {
        return ['line' => $node->getStartLine(), 'class' => $class, 'method' => $method->name->toString(), 'fault' => $fault];
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('each constructor that does not always make its record is found', ['tests/Fixtures/ConstructorShapes'], [['line' => 26, 'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking', 'method' => 'reserve', 'fault' => 'can give back no row'], ['line' => 31, 'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking', 'method' => 'reserve', 'fault' => 'inserts only when its key is free'], ['line' => 41, 'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking', 'method' => 'claim', 'fault' => 'can give back no row'], ['line' => 46, 'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking', 'method' => 'claim', 'fault' => 'inserts only when its key is free'], ['line' => 57, 'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking', 'method' => 'stamp', 'fault' => 'inserts only when its key is free'], ['line' => 62, 'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking', 'method' => 'copy', 'fault' => 'reads its table before it makes the row']]), new FixtureCase('the tool leaves only the read for a person', ['tests/Fixtures/ConstructorShapes'], [['line' => 26, 'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking', 'method' => 'reserve', 'fault' => 'can give back no row'], ['line' => 31, 'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking', 'method' => 'reserve', 'fault' => 'inserts only when its key is free'], ['line' => 41, 'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking', 'method' => 'claim', 'fault' => 'can give back no row'], ['line' => 46, 'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking', 'method' => 'claim', 'fault' => 'inserts only when its key is free'], ['line' => 57, 'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking', 'method' => 'stamp', 'fault' => 'inserts only when its key is free'], ['line' => 62, 'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking', 'method' => 'copy', 'fault' => 'reads its table before it makes the row']]), new FixtureCase('every model constructor makes its record', ['tests/Fixtures/ConstructorShapes'], [['line' => 26, 'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking', 'method' => 'reserve', 'fault' => 'can give back no row'], ['line' => 31, 'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking', 'method' => 'reserve', 'fault' => 'inserts only when its key is free'], ['line' => 41, 'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking', 'method' => 'claim', 'fault' => 'can give back no row'], ['line' => 46, 'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking', 'method' => 'claim', 'fault' => 'inserts only when its key is free'], ['line' => 57, 'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking', 'method' => 'stamp', 'fault' => 'inserts only when its key is free'], ['line' => 62, 'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking', 'method' => 'copy', 'fault' => 'reads its table before it makes the row']])];
    }
}
