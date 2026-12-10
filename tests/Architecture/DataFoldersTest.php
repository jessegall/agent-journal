<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\LooseDataValidator;

/**
 * Core's data classes sit in a folder of their subject under app/Data, such as app/Data/Messages, never loose in
 * app/Data itself; a domain's src/Data already is its subject.
 */
final class DataFoldersTest extends TestCase
{
    public function test_no_data_class_lies_loose_in_app_data(): void
    {
        $this->assertNoResults(ArchitectureTester::findingsOf(LooseDataValidator::class));
    }

    public function test_a_loose_data_class_is_pointed_out(): void
    {
        $folder = base_path('tests/Fixtures/DataFolders');
        $loose = ArchitectureTester::findings(new LooseDataValidator($folder), [$folder]);

        $this->assertSame(['LooseData.php'], $loose);
    }
}
