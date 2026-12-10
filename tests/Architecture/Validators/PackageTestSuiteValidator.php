<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use SimpleXMLElement;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every package's Unit, Machinery and entry tests (Commands, States, Routes, Mcp, Middleware, Reads) sit in a suite of
 * phpunit.xml, so the full run reaches a new package's tests without anyone editing the file. A fact is a suite
 * directory of phpunit.xml ("suite", the pattern) or a package test folder ("folder", its path from the project).
 *
 * @extends ArchitectureValidator<array{kind: string, value: string}>
 */
final readonly class PackageTestSuiteValidator extends ArchitectureValidator
{
    private const string PACKAGE_FOLDER = '~/(domain/[^/]+/tests'
        .'/(?:Unit|Machinery|Commands|States|Routes|Mcp|Middleware|Reads))/~';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'package-test-suites:1';
    }

    public function fileNames(): array
    {
        return ['phpunit.xml', '*.php'];
    }

    public function paths(): array
    {
        return [base_path('phpunit.xml'), base_path('domain')];
    }

    public function collect(ParsedFile $file): array
    {
        if (str_ends_with($file->path, 'phpunit.xml')) {
            $configuration = new SimpleXMLElement($file->code);
            $directories = $configuration->xpath('//testsuites/testsuite/directory') ?: [];

            return array_map(self::suiteOf(...), $directories);
        }

        if (self::regexMatch(self::PACKAGE_FOLDER, $file->path, $folder) !== 1) {
            return [];
        }

        return [['kind' => 'folder', 'value' => $folder[1]]];
    }

    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $suites = array_column(array_filter($all, fn (array $fact) => $fact['kind'] === 'suite'), 'value');
        $packages = array_filter($all, fn (array $fact) => $fact['kind'] === 'folder');
        $folders = array_unique(array_column($packages, 'value'));

        if ($folders === []) {
            return ['no package has a test folder to put in a suite'];
        }

        sort($folders);
        $uncovered = array_filter($folders, fn (string $folder) => ! self::isCovered($folder, $suites));

        return array_map(fn (string $folder) => "{$folder} is in no suite of phpunit.xml", array_values($uncovered));
    }

    public function message(): string
    {
        return 'Add each package test folder to a suite of phpunit.xml.';
    }

    /**
     * @return array{kind: string, value: string}
     */
    private static function suiteOf(SimpleXMLElement $folder): array
    {
        return ['kind' => 'suite', 'value' => (string) $folder];
    }

    /**
     * @param  list<string>  $suites
     */
    private static function isCovered(string $folder, array $suites): bool
    {
        return array_any($suites, fn (string $suite) => fnmatch($suite, $folder, FNM_PATHNAME));
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new FixtureCase('a package test folder inside a suite directory is kept', ['tests/Fixtures/PackageTestSuiteValidator/Covered'], []),
                    new FixtureCase(
                        'a package test folder in no suite directory is found',
                        ['tests/Fixtures/PackageTestSuiteValidator/Uncovered'],
                        ['domain/Notes/tests/Commands is in no suite of phpunit.xml'],
                    ),
                    new FixtureCase(
                        'a configuration with no package test folder is found',
                        ['tests/Fixtures/PackageTestSuiteValidator/Empty'],
                        ['no package has a test folder to put in a suite'],
                    ),
                ];
            }
        };
    }
}
