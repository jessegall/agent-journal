<?php

declare(strict_types=1);

namespace Tests\Architecture\Support\EntryPoints;

use App\Support\Reflection\Reflector;
use PHPUnit\Framework\TestCase;
use Tests\Architecture\Support\ClassesDeclared;
use Tests\Deprecated\Support\Entries\Attributes\OverTheWire;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\ScanCache;

/**
 * The entries the test classes of core and of every domain name in their Tests attributes, read by reflection, and
 * the test classes of no kind; the fixtures, the test machinery, abstract classes and the test case bases name none.
 */
final readonly class EntryAttributeReader
{
    /**
     * The folders whose classes are machinery or material for tests, never tests of an entry.
     */
    private const string UNJUDGED
        = '#^(tests/(Fixtures|Support|bin|Contracts|Measurements)/|domain/[^/]+/tests/(Fixtures|Support)/)#';

    /**
     * The folders whose tests are of their folder's kind: unit, machinery and architecture tests,
     * measurements run by their path, and the installation suite that runs against a real Docker.
     */
    private const string TYPE_FOLDERS = '#^((tests|domain/[^/]+/tests)/(Unit|Machinery|Measurements)/|tests/(Architecture|Docker)/)#';

    private const string TEST_CASE_FILE = 'TestCase.php';

    public function __construct(private string $root) {}

    /**
     * @return list<NamedEntry>
     */
    public function named(): array
    {
        $named = [];

        foreach ($this->testClasses() as $file => $classes) {
            foreach ($classes as $class) {
                $named = [...$named, ...$this->namedBy($file, $class)];
            }
        }

        return $named;
    }

    /**
     * Every judged test file, by its path from the project root.
     *
     * @return list<string>
     */
    public function files(): array
    {
        return array_keys($this->testClasses());
    }

    /**
     * Each test class of no kind, by its file: outside the unit, machinery and architecture folders, it names no entry
     * and runs against no mock.
     *
     * @return list<EntryTestFault>
     */
    public function ofNoType(): array
    {
        $found = [];

        foreach ($this->testClasses() as $file => $classes) {
            if (preg_match(self::TYPE_FOLDERS, $file) === 1) {
                continue;
            }

            foreach ($classes as $class) {
                if ($this->isTestOfNoType($file, $class)) {
                    $message = "{$file} is a test of no kind: move what only it proves, then delete it.";
                    $found[] = new EntryTestFault(EntryFault::OfNoType, $file, $message);
                }
            }
        }

        return $found;
    }

    /**
     * Each declared class under the tests that does not load, by its file: its namespace does not match its folder.
     *
     * @return list<string>
     */
    public function unloadable(): array
    {
        $unloadable = [];

        foreach ($this->testClasses() as $file => $classes) {
            foreach ($classes as $class) {
                if (! Reflector::exists($class)) {
                    $unloadable[] = "{$file} declares {$class}, which does not load: give it its folder's namespace.";
                }
            }
        }

        return $unloadable;
    }

    private function isTestOfNoType(string $file, string $class): bool
    {
        if (! Reflector::exists($class)) {
            return false;
        }

        $type = Reflector::of($class);

        return ! $type->isAbstract()
            && $type->isSubclassOf(TestCase::class)
            && $this->namedBy($file, $class) === []
            && $type->attributes(OverTheWire::class)->entries() === [];
    }

    /**
     * @return list<NamedEntry>
     */
    private function namedBy(string $file, string $class): array
    {
        if (! Reflector::exists($class) || Reflector::of($class)->isAbstract()) {
            return [];
        }

        $type = Reflector::of($class);
        $named = [];

        foreach (EntryType::cases() as $entryType) {
            foreach ($type->attributes($entryType->attribute())->entries() as $attribute) {
                $named[] = new NamedEntry($file, $class, $entryType, $attribute->instance()->entryName());
            }
        }

        return $named;
    }

    /**
     * The classes each judged test file declares, by its path from the project root.
     *
     * @return array<string, list<string>>
     */
    private function testClasses(): array
    {
        $folders = ["{$this->root}/tests", ...DomainFileReader::foldersMatching("{$this->root}/domain/*/tests")];
        $judged = [];

        foreach (ScanCache::findingsInFolders(new ClassesDeclared(), $folders) as $path => $classes) {
            $file = substr($path, strlen($this->root) + 1);

            if (preg_match(self::UNJUDGED, $file) !== 1 && basename($file) !== self::TEST_CASE_FILE) {
                $judged[$file] = $classes;
            }
        }

        return $judged;
    }
}
