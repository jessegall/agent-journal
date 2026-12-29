<?php

declare(strict_types=1);

namespace Tests\Http\Screens;

use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Extensions\Commands\KeepExtensionVersion\KeepExtensionVersionCommand;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Dto\CreateExtensionData;
use App\Engine\Extensions\Dto\CreateExtensionVersionData;
use App\Engine\Extensions\ExtensionFiles;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Http\Screens\Console\ExtensionPageOpener;
use Illuminate\Support\Facades\Artisan;
use Tests\Engine\Extensions\SmallPackage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ExtensionPageOpener::class)]
final class ExtensionPageOpenerTest extends EngineTestCase
{
    public function test_the_pages_open_as_the_owner_who_said_yes(): void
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

        $this->approve($version->id, $owner->id);

        $this->forgetSharedServices();

        $code = Artisan::call('journal:open-pages', ['version' => $version->id]);

        $this->assertSame(0, $code, Artisan::output());
    }

    #[WritesRecords('a yes is given on the page of the extensions, which no command does yet')]
    private function approve(string $versionId, string $ownerId): void
    {
        ExtensionVersion::query()->whereKey($versionId)->update(['approved_by_actor_id' => $ownerId]);
    }
}
