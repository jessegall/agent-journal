<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\CoreDomainText;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Core never names a domain, read as text in any file it is handed: a Domain\<Name> namespace, a domain/<Name> path or
 * a @domain/<name> frontend import, in code, strings, comments and docblocks alike. Each fault is "line<TAB>why". The
 * domains are the folders of the root's domain folder.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class CoreNamesDomainValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'core-names-domain:1:'.sha1(implode(',', $this->domains()));
    }

    public function paths(): array
    {
        return CoreDomainText::coreFiles(base_path());
    }

    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Support/CoreDomainText.php')];
    }

    public function collect(ParsedFile $file): array
    {
        $domains = $this->domains();
        $faults = [];

        foreach (explode("\n", $file->code) as $index => $line) {
            $named = CoreDomainText::mentionedDomain($line, $domains);

            if ($named !== null) {
                $faults[] = ($index + 1)."\tcore names the {$named} domain: reach it only through what it exports, and "
                    .'name it only in the composition files';
            }
        }

        return $faults;
    }

    public function message(): string
    {
        return 'Core reaches a domain only through what it exports.';
    }

    /**
     * The names of the domains under the domain folder and the fixture's.
     *
     * @return list<string>
     */
    private function domains(): array
    {
        $real = ParsedFile::filesMatching(base_path('domain/*'));
        $fixture = ParsedFile::filesMatching(base_path('tests/Deprecated/Fixtures/CoreDomainText/domain/*'));

        return array_values(array_unique(array_map(basename(...), [...$real, ...$fixture])));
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
                return [new FixtureCase('core names no domain', ['tests/Deprecated/Fixtures/CoreDomainText', 'tests/Deprecated/Fixtures/CoreDomainModelNames'], ['7	core names the Chat domain: reach it only through what it exports, and name it only in the composition files', '8	core names the Chat domain: reach it only through what it exports, and name it only in the composition files', '10	core names the Chat domain: reach it only through what it exports, and name it only in the composition files', '12	core names the Chat domain: reach it only through what it exports, and name it only in the composition files', '8	core names the External domain: reach it only through what it exports, and name it only in the composition files', '6	core names the External domain: reach it only through what it exports, and name it only in the composition files', '6	core names the External domain: reach it only through what it exports, and name it only in the composition files', '6	core names the External domain: reach it only through what it exports, and name it only in the composition files']), new FixtureCase('a domain name is reported in core and its relation api and skipped in composition and generated caches', ['tests/Deprecated/Fixtures/CoreDomainText', 'tests/Deprecated/Fixtures/CoreDomainModelNames'], ['7	core names the Chat domain: reach it only through what it exports, and name it only in the composition files', '8	core names the Chat domain: reach it only through what it exports, and name it only in the composition files', '10	core names the Chat domain: reach it only through what it exports, and name it only in the composition files', '12	core names the Chat domain: reach it only through what it exports, and name it only in the composition files', '8	core names the External domain: reach it only through what it exports, and name it only in the composition files', '6	core names the External domain: reach it only through what it exports, and name it only in the composition files', '6	core names the External domain: reach it only through what it exports, and name it only in the composition files', '6	core names the External domain: reach it only through what it exports, and name it only in the composition files'])];
            }
        };
    }
}
