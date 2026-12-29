<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Console\ExtensionTablesInstaller;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ExtensionTablesInstaller::class)]
final class ExtensionTablesInstallerTest extends EngineTestCase
{
    public function test_with_nothing_to_migrate_it_passes(): void
    {
        $this->assertSame(0, Artisan::call('journal:install-extension-tables'), Artisan::output());
    }
}
