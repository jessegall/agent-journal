<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Extensions\Commands\KeepExtensionTables\KeepExtensionTablesCommand;
use App\Engine\Extensions\Commands\KeepExtensionVersion\KeepExtensionVersionCommand;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Dto\CreateExtensionData;
use App\Engine\Extensions\Dto\CreateExtensionVersionData;
use App\Engine\Extensions\ExtensionFiles;
use App\Engine\Extensions\Models\ExtensionVersion;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(KeepExtensionTablesCommand::class)]
final class KeepExtensionTablesCommandTest extends EngineTestCase
{
    public function test_the_tables_are_kept_on_the_version_and_the_installed_extension(): void
    {
        $owner = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));
        $files = SmallPackage::files();

        $version = $this->dispatch(new KeepExtensionVersionCommand(
            new CreateExtensionData('acme/box-labels', 'box-labels', 'https://github.com/acme/box-labels', $owner->id),
            new CreateExtensionVersionData(
                commit: str_repeat('a', 40),
                version: 'v1.0.0',
                digest: ExtensionFiles::digestOf($files),
                files: ExtensionFiles::pack($files),
                facts: new ExtensionFacts(),
            ),
        ));

        $this->forgetSharedServices();

        Artisan::call('journal:keep-extension-tables', [
            'version' => $version->id,
            'table' => ['box_labels'],
        ]);

        $kept = ExtensionVersion::query()->findOrFail($version->id);

        $this->assertSame(['box_labels'], $kept->facts->tables);
        $this->assertSame(['box_labels'], $kept->extension->facts?->tables);
    }
}
