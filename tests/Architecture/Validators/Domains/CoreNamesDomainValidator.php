<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\CoreDomainText;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Core never names a domain, read as text in any file it is handed: a Domain\<Name> namespace, a domain/<Name> path or
 * a @domain/<name> frontend import, in code, strings, comments and docblocks alike. Each fault is "path:line<TAB>why". The
 * domains are the folders of the root's domain folder.
 *
 * @extends CodeValidator<string>
 */
final readonly class CoreNamesDomainValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'core-names-domain:1:'.sha1(implode(',', $this->domains()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return CoreDomainText::coreFiles(base_path());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/CoreDomainText.php'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $domains = $this->domains();
        $relative = ltrim(substr($file->path, strlen(base_path())), '/');
        $faults = [];

        foreach (explode("\n", $file->code) as $index => $line) {
            $named = CoreDomainText::mentionedDomain($line, $domains);

            if ($named !== null) {
                $faults[] = $relative.':'.($index + 1)."\tcore names the {$named} domain: reach it only through what it exports, and "
                    .'name it only in the composition files';
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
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
        $fixture = ParsedFile::filesMatching(base_path('tests/Fixtures/CoreDomainText/domain/*'));

        return array_values(array_unique(array_map(basename(...), [...$real, ...$fixture])));
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                    new FixtureCase('core names no domain', [
                        'tests/Fixtures/CoreDomainText',
                        'tests/Fixtures/CoreDomainModelNames',
                    ], [
                        'tests/Fixtures/CoreDomainText/app/Support/DomainReference.php:8	core names the External domain: reach it only through what it exports, and name it only in the composition files',
                        'tests/Fixtures/CoreDomainText/bootstrap/domains.php:6	core names the External domain: reach it only through what it exports, and name it only in the composition files',
                        'tests/Fixtures/CoreDomainText/config/external.php:6	core names the External domain: reach it only through what it exports, and name it only in the composition files',
                        'tests/Fixtures/CoreDomainText/tests/Support/DomainFixtureCall.php:6	core names the External domain: reach it only through what it exports, and name it only in the composition files',
                    ]),
                    new FixtureCase('a domain name is reported in core and its relation api and skipped in composition and generated caches', [
                        'tests/Fixtures/CoreDomainText',
                        'tests/Fixtures/CoreDomainModelNames',
                    ], [
                        'tests/Fixtures/CoreDomainText/app/Support/DomainReference.php:8	core names the External domain: reach it only through what it exports, and name it only in the composition files',
                        'tests/Fixtures/CoreDomainText/bootstrap/domains.php:6	core names the External domain: reach it only through what it exports, and name it only in the composition files',
                        'tests/Fixtures/CoreDomainText/config/external.php:6	core names the External domain: reach it only through what it exports, and name it only in the composition files',
                        'tests/Fixtures/CoreDomainText/tests/Support/DomainFixtureCall.php:6	core names the External domain: reach it only through what it exports, and name it only in the composition files',
                    ]),
                ];
            }
        };
    }
}
