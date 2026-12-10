<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use App\Support\Reflection\Reflector;
use Illuminate\Foundation\Testing\TestCase as LaravelTestCase;
use PHPUnit\Framework\TestCase as PhpUnitTestCase;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\TestClassMethodScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

final class TestMethodNamesTest extends TestCase
{
    private const array FRAMEWORK_TEST_CASES = [LaravelTestCase::class, PhpUnitTestCase::class];

    private const array LIFECYCLE_HOOKS = [
        'setUp',
        'tearDown',
        'assertPreConditions',
        'assertPostConditions',
        'onNotSuccessfulTest',
        'setUpTraits',
        'refreshApplication',
    ];

    #[TimeLimit(seconds: 20, reason: 'It scans test declarations in the core and its domains.')]
    public function test_no_fixture_method_uses_a_framework_test_case_method_name(): void
    {
        $folders = [base_path('tests'), ...DomainFileReader::domainFolders('tests')];
        $paths = DomainFileReader::in($folders);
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
        $declarations = ArchitectureTester::findingsByFile(TestClassMethodScan::class, $paths);
        $parents = $this->parentsOf($declarations);
        $reserved = $this->reservedNames();
        $prefix = base_path().'/';
        $findings = [];

        foreach ($declarations as $path => $classes) {
            $file = str_replace($prefix, '', $path);

            foreach ($classes as $class) {
                if (! $this->extendsTestCase($class['class'], $parents)) {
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
    private function parentsOf(array $declarations): array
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
     * @param  array<string, string|null>  $parents
     */
    private function extendsTestCase(string $class, array $parents): bool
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

        return false;
    }

    /**
     * @return array<string, true>
     */
    private function reservedNames(): array
    {
        $names = [];

        foreach (self::FRAMEWORK_TEST_CASES as $case) {
            $reflection = Reflector::of($case);

            foreach ($reflection->methods() as $method) {
                if ($method->isPrivate()) {
                    continue;
                }

                $names[strtolower($method->name())] = true;
            }
        }

        return $names;
    }
}
