<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Support\ScanCache\ParsedFile;

/**
 * The test suites a phpunit.xml declares, judged against the domains beside it: every domain with a tests folder has a
 * suite of its own, named after the domain and named in the default suites. DomainTestSuiteValidator finds what is
 * missing and DomainTestSuiteWriter writes it.
 */
final readonly class TestSuiteConfiguration
{
    /**
     * The default suites.
     */
    private const string DEFAULT_SUITES = 'defaultTestSuite="';

    /**
     * The suites end.
     */
    private const string SUITES_END = '    </testsuites>';

    /**
     * @param  string  $root  the folder of the phpunit.xml, which holds the domain folder
     * @param  string  $text  the phpunit.xml as it reads
     */
    public function __construct(
        private string $root,
        private string $text,
    ) {}

    /**
     * Each line of what is missing: a domain without its suite, or a suite the default suites leave out.
     *
     * @return list<string>
     */
    public function faults(): array
    {
        $faults = [];

        foreach ($this->testFolders() as $name => $folder) {
            if ($this->hasSuite($name, $folder) === false) {
                $faults[] = "the {$name} domain has no test suite of its own: add <testsuite name=\"{$name}\"> with {$folder}";
            }

            if ($this->isDefault($name) === false) {
                $faults[] = "the {$name} suite is not one of the default suites: add it to defaultTestSuite";
            }
        }

        return $faults;
    }

    /**
     * The phpunit.xml with a suite for every domain that has none, each added to the default suites.
     */
    public function withEverySuite(): string
    {
        $text = $this->text;

        foreach ($this->testFolders() as $name => $folder) {
            $text = $this->withSuite($text, $name, $folder);
        }

        return $text;
    }

    /**
     * The text with the domain's suite and its default entry added where they are missing.
     */
    private function withSuite(string $text, string $name, string $folder): string
    {
        $configuration = new self($this->root, $text);

        if ($configuration->hasSuite($name, $folder) === false) {
            $suite = "        <testsuite name=\"{$name}\">\n            <directory>{$folder}</directory>\n        </testsuite>\n";
            $text = str_replace(self::SUITES_END, $suite.self::SUITES_END, $text);
        }

        $configuration = new self($this->root, $text);

        if ($configuration->isDefault($name) === false) {
            $defaults = $configuration->defaultSuites();
            $written = self::DEFAULT_SUITES.implode(',', $defaults).'"';
            $wanted = self::DEFAULT_SUITES.implode(',', [...$defaults, $name]).'"';
            $text = str_replace($written, $wanted, $text);
        }

        return $text;
    }

    /**
     * The tests folder of every domain, relative to the root, keyed by the domain's name.
     *
     * @return array<string, string>
     */
    private function testFolders(): array
    {
        $paths = [
            ...ParsedFile::filesMatching("{$this->root}/domain/Core/*/tests"),
            ...ParsedFile::filesMatching("{$this->root}/domain/*/tests"),
        ];

        $folders = [];

        foreach ($paths as $path) {
            $folders[basename(dirname($path))] = substr($path, strlen($this->root) + 1);
        }

        unset($folders['Core']);

        return $folders;
    }

    /**
     * Whether a suite of that name holds that folder.
     */
    private function hasSuite(string $name, string $folder): bool
    {
        $opening = "<testsuite name=\"{$name}\">";
        $start = strpos($this->text, $opening);

        if ($start === false) {
            return false;
        }

        $end = strpos($this->text, '</testsuite>', $start);
        $suite = substr($this->text, $start, (int) $end - $start);

        return str_contains($suite, "<directory>{$folder}</directory>");
    }

    /**
     * Whether the default suites name the suite.
     */
    private function isDefault(string $name): bool
    {
        return in_array($name, $this->defaultSuites(), true);
    }

    /**
     * The suites a run without --testsuite runs.
     *
     * @return list<string>
     */
    private function defaultSuites(): array
    {
        $start = strpos($this->text, self::DEFAULT_SUITES);

        if ($start === false) {
            return [];
        }

        $from = $start + strlen(self::DEFAULT_SUITES);
        $end = (int) strpos($this->text, '"', $from);
        $list = substr($this->text, $from, $end - $from);

        return array_values(array_filter(explode(',', $list)));
    }
}
