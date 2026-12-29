<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Tests;

use App\Engine\Reflection\Reflector;
use Illuminate\Foundation\Testing;
use Override;
use PhpParser\Node\Stmt\Class_;
use PHPUnit\Framework;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Validators\Tests;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\FolderFileIndex;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * @extends CodeValidator<array{class: string, parent: string, methods: list<array{name: string, line: int, protected: bool}>}>
 */
final readonly class TestClassMethodScan extends CodeValidator
{
    /**
     * The test cases of Laravel and PHPUnit, whose method names no test class takes over.
     */
    private const array FRAMEWORK_TEST_CASES = [Testing\TestCase::class, Framework\TestCase::class];

    /**
     * The methods a test class may fill in.
     */
    private const array LIFECYCLE_HOOKS = [
        'setUp',
        'tearDown',
        'assertPreConditions',
        'assertPostConditions',
        'onNotSuccessfulTest',
        'setUpTraits',
        'refreshApplication',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'test-class-methods';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $classes = NodeIndex::findInstanceOf($file->statements, Class_::class);
        $declarations = [];

        foreach ($classes as $class) {
            if ($class->namespacedName === null || $class->extends === null) {
                continue;
            }

            $declarations[] = [
                'class' => $class->namespacedName->toString(),
                'parent' => $class->extends->toString(),
                'methods' => $this->declaredMethodsOf($class),
            ];
        }

        return $declarations;
    }

    /**
     * @param  Class_  $class
     * @return list<array{name: string, line: int, protected: bool}>
     */
    private function declaredMethodsOf(Class_ $class): array
    {
        $methods = [];

        foreach ($class->getMethods() as $method) {
            if ($method->isPublic()) {
                continue;
            }

            $methods[] = [
                'name' => $method->name->toString(),
                'line' => $method->getStartLine(),
                'protected' => $method->isProtected(),
            ];
        }

        return $methods;
    }

    /**
     * The methods of the test classes that carry a name a framework test case already defines.
     *
     * @param  array<string, list<array{class: string, parent: string|null, methods: list<array{name: string, line: int, protected: bool}>}>>  $declarations
     * @return list<string>
     */
    public static function collisionsAmong(array $declarations): array
    {
        $parents = self::parentsOf($declarations);
        $reserved = self::reservedNames();
        $findings = [];

        foreach ($declarations as $path => $classes) {
            $file = CodeValidatorRegistry::relativePathOf($path);

            foreach ($classes as $class) {
                if (! self::extendsTestCase($class['class'], $parents)) {
                    continue;
                }

                foreach ($class['methods'] as $method) {
                    $name = $method['name'];
                    $hook = $method['protected'] && in_array($name, self::LIFECYCLE_HOOKS, true);

                    if ($hook || ! isset($reserved[strtolower($name)])) {
                        continue;
                    }

                    $findings[] = "{$file}:{$method['line']} Rename {$name}(), which a framework test case already defines.";
                }
            }
        }

        return $findings;
    }

    /**
     * @param  array<string, list<array{class: string, parent: string|null}>>  $declarations
     * @return array<string, string|null>
     */
    private static function parentsOf(array $declarations): array
    {
        $parents = [];

        foreach ($declarations as $classes) {
            foreach ($classes as $class) {
                $parents[$class['class']] = $class['parent'];
            }
        }

        return $parents;
    }

    /**
     * Whether the class extends a test case of the framework, through any of the parents declared.
     *
     * @param  array<string, string|null>  $parents
     */
    private static function extendsTestCase(string $class, array $parents): bool
    {
        $name = $class;
        $seen = [];

        while (isset($parents[$name]) && ! isset($seen[$name])) {
            $seen[$name] = true;

            $name = $parents[$name];

            if (in_array($name, self::FRAMEWORK_TEST_CASES, true)) {
                return true;
            }
        }

        // A package is judged alone, so a test case of the journal stands for the framework's.
        return str_starts_with($name, 'Tests\Support\\') && str_ends_with($name, 'TestCase');
    }

    /**
     * @return array<string, true>
     */
    private static function reservedNames(): array
    {
        $names = [];

        foreach (self::FRAMEWORK_TEST_CASES as $case) {
            foreach (Reflector::of($case)->methods() as $method) {
                if (! $method->isPrivate()) {
                    $names[strtolower($method->name())] = true;
                }
            }
        }

        return $names;
    }

    // ----------[ Tests ]----------

    /**
     * The rule's own tests.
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
                    new FixtureCase('method collisions are reported without loading the test class', ['tests/Fixtures/TestMethods/NoteCase.php'], [
                        [
                            'class' => 'Tests\Fixtures\TestMethods\BaseNoteCase',
                            'parent' => 'Illuminate\Foundation\Testing\TestCase',
                            'methods' => [],
                        ],
                        [
                            'class' => 'Tests\Fixtures\TestMethods\NoteCase',
                            'parent' => 'Tests\Fixtures\TestMethods\BaseNoteCase',
                            'methods' => [
                                [
                                    'name' => 'post',
                                    'line' => 13,
                                    'protected' => false,
                                ],
                                [
                                    'name' => 'AssertSame',
                                    'line' => 15,
                                    'protected' => true,
                                ],
                                [
                                    'name' => 'setUp',
                                    'line' => 17,
                                    'protected' => true,
                                ],
                                [
                                    'name' => 'postNote',
                                    'line' => 19,
                                    'protected' => false,
                                ],
                            ],
                        ],
                    ]),
                ];
            }

            #[TimeLimit(seconds: 20, reason: 'It scans test declarations in the core and its domains.')]
            public function test_no_fixture_method_uses_a_framework_test_case_method_name(): void
            {
                $folders = [base_path('tests'), ...DomainFileReader::domainFolders('tests')];

                $paths = FolderFileIndex::phpFilesIn($folders);
                $fixtures = base_path('tests/Fixtures').'/';
                $tests = array_filter($paths, fn (string $path): bool => ! str_starts_with($path, $fixtures));
                $findings = $this->collisionsIn(array_values($tests));

                $this->assertNoResults($findings);
            }

            public function test_method_collisions_are_reported_without_loading_the_test_class(): void
            {
                $fixture = 'tests/Fixtures/TestMethods/NoteCase.php';
                $findings = $this->collisionsIn([base_path($fixture)]);
                $locations = self::locationsOf($findings);

                $this->assertSame(["{$fixture}:13", "{$fixture}:15"], $locations);
            }

            /**
             * @param  list<string>  $paths
             * @return list<string>
             */
            private function collisionsIn(array $paths): array
            {
                return TestClassMethodScan::collisionsAmong(
                    CodeValidatorRegistry::findingsByFile(TestClassMethodScan::class, $paths),
                );
            }
        };
    }
}
