<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Tools\Models\ConstructorsAlwaysMake;

/**
 * The named constructors of a file's classes that may make no row: one that can give back null, an option or a yes or
 * no, one that inserts only when the key is free, and one that reads the table before it makes the row.
 *
 * @phpstan-type ConstructorFault array{line: int, class: string, method: string, fault: string}
 *
 * @extends CodeValidator<ConstructorFault>
 */
final readonly class ConstructorShapeScan extends CodeValidator
{
    /**
     * The gives back nothing.
     */
    public const string GIVES_BACK_NOTHING = 'can give back no row';

    /**
     * The inserts if absent.
     */
    public const string INSERTS_IF_ABSENT = 'inserts only when its key is free';

    /**
     * The reads first.
     */
    public const string READS_FIRST = 'reads its table before it makes the row';

    /**
     * Return types that let a constructor give back something other than the row it made.
     */
    private const array EMPTY_RESULTS = [
        'null',
        'bool',
        'Option',
        'PhpOption\Option',
        'App\Engine\Options\Option',
    ];

    /**
     * Static calls that read the table, or make a row only when none is found.
     */
    private const array READS = [
        'query',
        'firstOrCreate',
        'firstOrNew',
        'updateOrCreate',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'constructor-shapes-2';
    }

    /**
     * @param  ParsedFile  $file
     * @return list<ConstructorFault>
     */
    #[Override]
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

    /**
     * @param  Node  $node
     * @param  string  $class
     * @return bool
     */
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
     * @param  Stmt\ClassMethod  $method
     * @param  string  $class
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
     * @param  Stmt\ClassMethod  $method
     * @return list<Expr\MethodCall>
     */
    private static function insertIfAbsentCallsIn(Stmt\ClassMethod $method): array
    {
        /** @var list<Expr\MethodCall> $calls */
        $calls = NodeIndex::find($method->stmts ?? [], self::isInsertIfAbsent(...));

        return $calls;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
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
     * @param  Node|null  $type
     * @return list<string>
     */
    private static function typeNamesOf(Node|null $type = null): array
    {
        return match (true) {
            $type instanceof Node\NullableType => [
                'null',
                ...self::typeNamesOf($type->type),
            ],
            $type instanceof Node\UnionType, $type instanceof Node\IntersectionType => array_merge(
                ...array_map(self::typeNamesOf(...), $type->types),
            ),
            $type instanceof Node\Name, $type instanceof Node\Identifier => [$type->toString()],
            default => [],
        };
    }

    /**
     * @param  Node  $node
     * @param  string  $class
     * @param  Stmt\ClassMethod  $method
     * @param  string  $fault
     * @return ConstructorFault
     */
    private static function faultAt(Node $node, string $class, Stmt\ClassMethod $method, string $fault): array
    {
        return [
            'line' => $node->getStartLine(),
            'class' => $class,
            'method' => $method->name->toString(),
            'fault' => $fault,
        ];
    }

    // ----------[ Tests ]----------

    /**
     * A model's named constructor always makes its row and gives it back: it never gives back null, an option or a yes or
     * no, never inserts only when its key is free and never reads its table first. Whether the row is there already is
     * asked by the caller, under its parent's lock.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new /** @phpstan-import-type ConstructorFault from ConstructorShapeScan */
        class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('each constructor that does not always make its record is found', ['tests/Fixtures/ConstructorShapes'], [
                        [
                            'line' => 26,
                            'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking',
                            'method' => 'reserve',
                            'fault' => 'can give back no row',
                        ],
                        [
                            'line' => 31,
                            'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking',
                            'method' => 'reserve',
                            'fault' => 'inserts only when its key is free',
                        ],
                        [
                            'line' => 41,
                            'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking',
                            'method' => 'claim',
                            'fault' => 'can give back no row',
                        ],
                        [
                            'line' => 46,
                            'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking',
                            'method' => 'claim',
                            'fault' => 'inserts only when its key is free',
                        ],
                        [
                            'line' => 57,
                            'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking',
                            'method' => 'stamp',
                            'fault' => 'inserts only when its key is free',
                        ],
                        [
                            'line' => 62,
                            'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking',
                            'method' => 'copy',
                            'fault' => 'reads its table before it makes the row',
                        ],
                    ]),
                    new FixtureCase('the tool leaves only the read for a user', ['tests/Fixtures/ConstructorShapes'], [
                        [
                            'line' => 26,
                            'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking',
                            'method' => 'reserve',
                            'fault' => 'can give back no row',
                        ],
                        [
                            'line' => 31,
                            'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking',
                            'method' => 'reserve',
                            'fault' => 'inserts only when its key is free',
                        ],
                        [
                            'line' => 41,
                            'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking',
                            'method' => 'claim',
                            'fault' => 'can give back no row',
                        ],
                        [
                            'line' => 46,
                            'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking',
                            'method' => 'claim',
                            'fault' => 'inserts only when its key is free',
                        ],
                        [
                            'line' => 57,
                            'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking',
                            'method' => 'stamp',
                            'fault' => 'inserts only when its key is free',
                        ],
                        [
                            'line' => 62,
                            'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking',
                            'method' => 'copy',
                            'fault' => 'reads its table before it makes the row',
                        ],
                    ]),
                    new FixtureCase('every model constructor makes its record', ['tests/Fixtures/ConstructorShapes'], [
                        [
                            'line' => 26,
                            'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking',
                            'method' => 'reserve',
                            'fault' => 'can give back no row',
                        ],
                        [
                            'line' => 31,
                            'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking',
                            'method' => 'reserve',
                            'fault' => 'inserts only when its key is free',
                        ],
                        [
                            'line' => 41,
                            'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking',
                            'method' => 'claim',
                            'fault' => 'can give back no row',
                        ],
                        [
                            'line' => 46,
                            'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking',
                            'method' => 'claim',
                            'fault' => 'inserts only when its key is free',
                        ],
                        [
                            'line' => 57,
                            'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking',
                            'method' => 'stamp',
                            'fault' => 'inserts only when its key is free',
                        ],
                        [
                            'line' => 62,
                            'class' => 'Tests\Fixtures\ConstructorShapes\Models\Booking',
                            'method' => 'copy',
                            'fault' => 'reads its table before it makes the row',
                        ],
                    ]),
                ];
            }

            /**
             * The fixtures.
             */
            private const string FIXTURES = 'tests/Fixtures/ConstructorShapes';

            /**
             * The folder every model lives in.
             */
            private const string MODELS = '/Models/';

            /**
             * The fix.
             */
            private const string FIX = 'Make the row and give it back; the caller asks has... under its parent lock first. '
                .'php tools/refactor constructors-always-make --apply rewrites the constructors and lists the callers:';

            public function test_each_constructor_that_does_not_always_make_its_record_is_found(): void
            {
                $file = self::FIXTURES.'/Models/Booking.php';

                $expected = [
                    "{$file}:26 Booking::reserve ".ConstructorShapeScan::GIVES_BACK_NOTHING,
                    "{$file}:31 Booking::reserve ".ConstructorShapeScan::INSERTS_IF_ABSENT,
                    "{$file}:41 Booking::claim ".ConstructorShapeScan::GIVES_BACK_NOTHING,
                    "{$file}:46 Booking::claim ".ConstructorShapeScan::INSERTS_IF_ABSENT,
                    "{$file}:57 Booking::stamp ".ConstructorShapeScan::INSERTS_IF_ABSENT,
                    "{$file}:62 Booking::copy ".ConstructorShapeScan::READS_FIRST,
                ];

                $this->assertSame($expected, self::findingsIn([base_path(self::FIXTURES)]));
            }

            public function test_the_tool_leaves_only_the_read_for_a_user(): void
            {
                $found = self::findingsAfterTool(new ConstructorsAlwaysMake(), ConstructorShapeScan::class, [self::FIXTURES]);
                $left = array_map(self::nameOf(...), $found);

                $this->assertSame(['Booking::copy '.ConstructorShapeScan::READS_FIRST], $left);
            }

            public function test_every_model_constructor_makes_its_record(): void
            {
                $findings = self::findingsIn([app_path(), ...DomainFileReader::domainCode()]);

                $this->assertNoResults($findings, self::FIX."\n".implode("\n", $findings));
            }

            /**
             * @param  ConstructorFault  $fault
             * @return string
             */
            private static function nameOf(array $fault): string
            {
                $method = class_basename($fault['class']).'::'.$fault['method'];

                return "{$method} {$fault['fault']}";
            }

            /**
             * Every fault of every constructor in the folders, as "path:line Class::method fault".
             *
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function findingsIn(array $folders): array
            {
                $findings = [];

                foreach (CodeValidatorRegistry::findingsInFolders(ConstructorShapeScan::class, $folders) as $path => $faults) {
                    if (! str_contains($path, self::MODELS)) {
                        continue;
                    }

                    foreach ($faults as $fault) {
                        $findings[] = self::findingOf($path, $fault);
                    }
                }

                sort($findings);

                return $findings;
            }

            /**
             * @param  string  $path
             * @param  ConstructorFault  $fault
             * @return string
             */
            private static function findingOf(string $path, array $fault): string
            {
                $relative = substr($path, strlen(base_path()) + 1);
                $method = class_basename($fault['class'])."::{$fault['method']}";

                return "{$relative}:{$fault['line']} {$method} {$fault['fault']}";
            }
        };
    }
}
