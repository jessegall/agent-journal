<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Tests;

use App\Engine\Testing\EngineTestCase;
use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A test extends the engine's test case, and plays Docker, a driver and the HTTP client from their recordings and fakes,
 * never from answers written by hand into a mock. The faults are a test class that does not extend EngineTestCase, and a
 * mock of a Docker, driver or HTTP client type. Each finding is "line<TAB>what".
 *
 * @extends CodeValidator<string>
 */
final readonly class TestBaseValidator extends CodeValidator
{
    /**
     * The mocked types.
     */
    private const array MOCKED_TYPES = [
        'App\\Engine\\Docker\\',
        'App\\Engine\\Drivers\\',
        'App\\Drivers\\',
        'Illuminate\\Http\\Client\\',
    ];

    /**
     * The architecture suite's own harness, which its runner starts apart from the app.
     */
    private const string ARCHITECTURE_SUITE = '/tests/Architecture/';

    /**
     * The mock methods.
     */
    private const array MOCK_METHODS = [
        'mock',
        'partialMock',
        'spy',
        'createMock',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'test-bases:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*Test.php',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('tests'),
            base_path('domain'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (str_contains($file->path, self::ARCHITECTURE_SUITE)) {
            return [];
        }

        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if (self::isOffBase($class)) {
                $findings[] = "{$class->getStartLine()}\tdoes not extend EngineTestCase";
            }
        }

        $calls = [
            ...NodeIndex::findInstanceOf($file->statements, MethodCall::class),
            ...NodeIndex::findInstanceOf($file->statements, StaticCall::class),
        ];

        foreach ($calls as $call) {
            foreach (self::mockedTypeOf($call) as $type) {
                $findings[] = "{$call->getStartLine()}\tmocks {$type}";
            }
        }

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A test extends EngineTestCase and plays Docker, drivers and the HTTP client from SeenDocker, RecordedDocker, '
            .'recordings and Http::fake(), never a hand-written mock.';
    }

    /**
     * Whether the class is a test that does not stand on the engine's test case.
     */
    private static function isOffBase(Class_ $class): bool
    {
        if ($class->namespacedName === null || $class->isAbstract()) {
            return false;
        }

        /** @var class-string $name */
        $name = $class->namespacedName->toString();

        return self::holdsTests($class) && ! ParsedFile::reflectionOf($name)->isSubclassOf(EngineTestCase::class);
    }

    /**
     * Whether the class holds a test method.
     */
    private static function holdsTests(Class_ $class): bool
    {
        foreach ($class->getMethods() as $method) {
            if (str_starts_with($method->name->toString(), 'test')) {
                return true;
            }
        }

        return false;
    }

    /**
     * The Docker, driver or HTTP client type the call mocks; none for any other call.
     *
     * @param  MethodCall|StaticCall  $call
     * @return list<string>
     */
    private static function mockedTypeOf(MethodCall|StaticCall $call): array
    {
        $isMockCall = $call->name instanceof Identifier && in_array($call->name->toString(), self::MOCK_METHODS, true);
        $first = $call->args[0] ?? null;

        if (! $isMockCall || ! $first instanceof Arg || ! $first->value instanceof ClassConstFetch) {
            return [];
        }

        $class = $first->value->class;
        $type = $class instanceof Name ? $class->toString() : '';

        foreach (self::MOCKED_TYPES as $prefix) {
            if (str_starts_with($type, $prefix)) {
                return [
                    $type,
                ];
            }
        }

        return [];
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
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
                    new FixtureCase('a plain PHPUnit test and a hand-mocked Docker are caught', ['tests/Fixtures/TestBases'], [
                        "10\tdoes not extend EngineTestCase",
                        "14\tmocks App\\Engine\\Docker\\Contracts\\DockerService",
                    ]),
                ];
            }
        };
    }
}
