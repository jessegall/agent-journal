<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\FrontendImportValidator;

final class CoreFrontendOfOneDomainTest extends TestCase
{
    public function test_core_files_imported_by_one_domain_live_in_that_domain(): void
    {
        $found = FrontendImportValidator::ofKind(
            ArchitectureTester::findingsOf(FrontendImportValidator::class),
            FrontendImportValidator::CORE_OF_ONE_DOMAIN,
        );

        $this->assertNoResults(array_column($found, 'domain', 'file'));
    }

    public function test_core_use_keeps_a_file_in_core_and_a_domain_only_import_is_reported(): void
    {
        $fixture = base_path('tests/Fixtures/CoreCodeOfOneDomain');
        $validator = new FrontendImportValidator($fixture, ['importer' => 'domain/Importer/resources/js']);
        $found = FrontendImportValidator::ofKind(
            $validator->validate(ArchitectureTester::findingsByFile($validator, [$fixture])),
            FrontendImportValidator::CORE_OF_ONE_DOMAIN,
        );

        $domains = array_column($found, 'domain', 'file');

        $this->assertSame(['resources/js/shared/onlyImported.ts' => 'Importer'], $domains);
    }
}
