<?php

declare(strict_types=1);

namespace Tests\Support\Subjects;

use ReflectionClass;
use RuntimeException;
use Tests\Support\EngineTestCase;

/**
 * Refuses missing, invalid and duplicate test subjects before a suite can run. A subject has one test class for the
 * domains that are on: one in the tests of its domain, one for each set of optional domains beside it, and one in
 * `tests`, where every domain is on.
 *
 * @phpstan-import-type Subject from TestClassReader
 * @phpstan-import-type TestClass from TestClassReader
 */
final readonly class TestSubjectGuard
{
    private TestSubjectIndex $index;

    public function __construct(private string $root)
    {
        $this->index = new TestSubjectIndex($root);
    }

    /**
     * The number of walker exemptions, after every test class has passed the subject check.
     */
    public function verify(bool $isExtension = false): int
    {
        $index = new TestSubjectIndex($this->root);
        $files = $isExtension ? $index->extensionClasses() : $index->classes();

        return $this->verifyFiles($files);
    }

    /**
     * Checks the selected classes and the folders where their subjects could be named again.
     *
     * @param  array<class-string, string>  $selected
     * @param  bool  $isExtension
     * @return int
     */
    public function verifySelected(array $selected, bool $isExtension = false): int
    {
        $files = [];
        $folders = [];

        foreach ($selected as $name => $path) {
            $relative = substr($path, strlen($this->root) + 1);
            $class = new ReflectionClass($name);
            $declarations = $files[$relative] ?? $this->index->declarationsAt($path);

            foreach ($declarations as &$declaration) {
                if ($declaration['name'] === $name && $class->isSubclassOf(EngineTestCase::class)) {
                    $declaration['parent'] = EngineTestCase::class;
                }

                if (! $isExtension && $declaration['name'] === $name) {
                    array_push($folders, ...$this->foldersOf($declaration, $relative));
                }
            }

            unset($declaration);

            $files[$relative] = $declarations;
        }

        $siblings = $isExtension ? $this->index->extensionClasses() : $this->index->classesIn($folders);

        return $this->verifyFiles($files + $siblings);
    }

    /**
     * The domain and shared tests of the subject, or the selected test's folder for an engine subject.
     *
     * @param  TestClass  $class
     * @param  string  $path
     * @return list<string>
     */
    private function foldersOf(array $class, string $path): array
    {
        foreach ($class['subjects'] as $subject) {
            $name = $subject['name'];
            $source = $subject['kind'] === 'class' ? str_replace('\\', '/', lcfirst($name)) : $name;

            if (preg_match('~^(domain/(?:Core/)?([^/]+))/~', $source, $matches) === 1) {
                return [$this->root.'/'.$matches[1].'/tests', $this->root.'/tests/'.$matches[2]];
            }
        }

        return [$this->root.'/'.dirname($path)];
    }

    /**
     * Checks each declaration and returns the number of walker exemptions.
     *
     * @param  array<string, list<TestClass>>  $files
     * @return int
     */
    private function verifyFiles(array $files): int
    {
        $parents = self::parentsOf($files);
        $findings = [];
        $owners = [];
        $walkers = 0;

        foreach ($files as $path => $classes) {
            foreach ($classes as $class) {
                if ($class['abstract']) {
                    continue;
                }

                $walkers += $class['walkers'];
                $finding = $this->findingOf($class, $parents, $path, $owners);

                if ($finding !== '') {
                    $findings[] = $finding;
                }
            }
        }

        if ($findings !== []) {
            sort($findings);

            $report = implode("\n", $findings);

            throw new RuntimeException("Test subject check failed ({$walkers} walker exemptions):\n{$report}");
        }

        return $walkers;
    }

    /**
     * The inheritance links that let feature subclasses be recognised without loading their files.
     *
     * @param  array<string, list<TestClass>>  $files
     * @return array<string, string>
     */
    private static function parentsOf(array $files): array
    {
        $parents = [];

        foreach ($files as $classes) {
            foreach ($classes as $class) {
                $parents[strtolower($class['name'])] = strtolower($class['parent']);
            }
        }

        return $parents;
    }

    /**
     * The violation on this class, or an empty string after registering its subject.
     *
     * @param  TestClass  $class
     * @param  array<string, string>  $parents
     * @param  string  $path
     * @param  array<string, string>  $owners
     * @return string
     */
    private function findingOf(array $class, array $parents, string $path, array &$owners): string
    {
        $owner = "{$path} ({$class['name']})";
        $marks = count($class['subjects']) + $class['walkers'] + $class['stories'];

        if ($marks > 1) {
            return "{$owner}: name one #[TestSubject], or carry one #[WalkerTest] or #[Story].";
        }

        if ($class['stories'] > 0 && ! str_contains($path, 'tests/Stories/')) {
            return "{$owner}: a #[Story] stands in tests/Stories.";
        }

        if ($marks === 0 && self::isFeature($class['name'], $parents)) {
            return "{$owner}: missing #[TestSubject].";
        }

        if ($class['subjects'] === []) {
            return '';
        }

        $subject = $class['subjects'][0];
        $key = $this->keyOf($subject);

        if ($key === '') {
            return "{$owner}: invalid #[TestSubject] {$subject['name']}; name a class or an existing script or migration.";
        }

        $place = $key.' '.self::domainsOf($class, $path);

        if (isset($owners[$place])) {
            return "{$subject['name']} is named by {$owners[$place]} and {$owner}.";
        }

        $owners[$place] = $owner;

        return '';
    }

    /**
     * The domains that are on while the class runs: those of the folder it lies in, and the optional ones it names.
     *
     * @param  TestClass  $class
     * @param  string  $path
     * @return string
     */
    private static function domainsOf(array $class, string $path): string
    {
        return implode(' ', [strstr($path, 'tests/', true), ...$class['domains']]);
    }

    /**
     * The subject's identity, or an empty string for an invalid mark or a missing script.
     *
     * @param  Subject  $subject
     * @return string
     */
    private function keyOf(array $subject): string
    {
        if ($subject['kind'] === 'class') {
            return 'class:'.strtolower($subject['name']);
        }

        if ($subject['kind'] === 'path' && $subject['name'] !== '') {
            $path = $this->root.'/'.$subject['name'];

            if (! str_contains($path, "\0") && is_file($path) && realpath($path) === $path) {
                return 'path:'.$subject['name'];
            }
        }

        return '';
    }

    /**
     * Whether the class extends EngineTestCase, including through another test base.
     *
     * @param  string  $class
     * @param  array<string, string>  $parents
     * @return bool
     */
    private static function isFeature(string $class, array $parents): bool
    {
        $parent = strtolower($class);
        $engine = strtolower(EngineTestCase::class);
        $visited = [];

        while ($parent !== '' && ! isset($visited[$parent])) {
            if ($parent === $engine) {
                return true;
            }

            $visited[$parent] = true;

            $parent = $parents[$parent] ?? '';
        }

        return false;
    }
}
