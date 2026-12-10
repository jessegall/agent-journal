<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Sharing;

use App\Deprecated\Http\Responses\Sharing\SharingAssetManifest;
use App\Deprecated\Sharing\Exceptions\SharedAddressMissing;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Carbon\CarbonImmutable;
use Tests\Deprecated\Commands\Sharing\SharingTestCase;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;

/**
 * The share reader's manifest is read through the funnel: once while it is unchanged, again after a build rewrote it,
 * with no restart, and as no files before the reader was built.
 */
final class SharingAssetsTest extends SharingTestCase
{
    use UsesTemporaryRootFolders;

    private string $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->project = $this->useTemporaryFolderFor(RootFolder::Project);
        mkdir("{$this->project}/public/".SharingAssetManifest::FOLDER, 0o755, true);
        CarbonImmutable::setTestNow(CarbonImmutable::now()->addMinute());
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_an_unchanged_manifest_is_read_once_and_a_rebuilt_one_is_seen_at_once(): void
    {
        $this->build('assets/reader-1.css');
        $assets = $this->app->make(SharingAssetManifest::class);

        $this->assertSame('text/css', $assets->fileResponse('assets/reader-1.css')->headers->get('Content-Type'));
        $this->assertSame('assets/reader-1.css', $assets->stylesheet());
        $this->assertSame(1, $this->app->make(FileService::class)->readCount($this->manifest()));

        $this->build('assets/reader-two.css');

        $this->assertSame('text/css', $assets->fileResponse('assets/reader-two.css')->headers->get('Content-Type'));
        $this->assertThrows(fn () => $assets->fileResponse('assets/reader-1.css'), SharedAddressMissing::class);
    }

    public function test_before_the_reader_was_built_no_file_is_listed(): void
    {
        $assets = $this->app->make(SharingAssetManifest::class);

        $this->assertThrows(fn () => $assets->fileResponse('assets/reader-1.css'), SharedAddressMissing::class);
        $this->assertNull($assets->stylesheet());
    }

    private function build(string $stylesheet): void
    {
        $folder = "{$this->project}/public/".SharingAssetManifest::FOLDER;
        $this->makeFolder(dirname("{$folder}/{$stylesheet}"));
        file_put_contents("{$folder}/{$stylesheet}", 'body {}');
        file_put_contents(
            "{$this->project}/public/".SharingAssetManifest::FOLDER.'/manifest.json',
            json_encode(['resources/css/sharing.css' => ['file' => $stylesheet]], JSON_THROW_ON_ERROR),
        );
    }

    private function makeFolder(string $folder): void
    {
        if (! is_dir($folder)) {
            mkdir($folder, 0o755, true);
        }
    }

    private function manifest(): FilePath
    {
        return FilePath::in(RootFolder::Project, 'public/'.SharingAssetManifest::FOLDER.'/manifest.json');
    }
}
