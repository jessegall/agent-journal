<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\FrontendLayout;

final class CoreFrontendOfOneDomainTest extends TestCase
{
    public function test_core_files_imported_by_one_domain_live_in_that_domain(): void
    {
        $this->assertNoResults(FrontendLayout::forProject(base_path())->coreFilesImportedByOneDomain());
    }

    public function test_core_use_keeps_a_file_in_core_and_a_domain_only_import_is_reported(): void
    {
        $fixture = base_path('tests/Fixtures/CoreCodeOfOneDomain');
        $layout = new FrontendLayout($fixture, ['domain/Importer/resources/js'], ['@shared/' => 'resources/js/shared/']);

        $this->assertSame(['resources/js/shared/onlyImported.ts' => 'Importer'], $layout->coreFilesImportedByOneDomain());
    }
}
