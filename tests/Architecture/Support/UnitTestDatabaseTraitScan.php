<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\Reflector;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Support\CommitsHookRecords;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * The unit test classes of a project that use a database trait, which a unit test may not: it runs without the
 * database, so it stays fast.
 */
final readonly class UnitTestDatabaseTraitScan
{
    private const array TRAITS = [RefreshHookDatabase::class, CommitsHookRecords::class];

    public function __construct(private string $root) {}

    /**
     * @return list<string>
     */
    public function users(): array
    {
        $folders = [
            ...DomainFileReader::foldersMatching("{$this->root}/tests/Unit"),
            ...DomainFileReader::foldersMatching("{$this->root}/domain/*/tests/Unit"),
        ];
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(ClassesDeclared::class, $folders) as $path => $classes) {
            $file = substr($path, strlen($this->root) + 1);

            foreach ($classes as $class) {
                foreach (array_intersect(self::TRAITS, $this->traitsOf($class)) as $trait) {
                    $found[] = "{$file} uses ".class_basename($trait).': a unit test runs without the database, so move it to its entry test or to tests/Machinery.';
                }
            }
        }

        return $found;
    }

    /**
     * @return list<string>
     */
    private function traitsOf(string $class): array
    {
        return Reflector::exists($class) ? array_values(class_uses_recursive($class)) : [];
    }
}
