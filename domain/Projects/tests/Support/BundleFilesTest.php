<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use Domain\Projects\Data\BundleManifestData;
use Domain\Projects\Support\BundleFiles;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BundleFiles::class)]
final class BundleFilesTest extends EngineTestCase
{
    public function test_a_part_can_be_retried_and_a_bundle_is_published_only_after_both_parts_match(): void
    {
        $files = $this->bundleFiles();
        $folder = $files->openFolder((string) Str::ulid(), (string) Str::ulid());
        $first = str_repeat('a', BundleManifestData::PART_SIZE);
        $last = 'The rest of the bundle';
        $whole = $first.$last;
        $manifest = BundleManifestData::validateAndCreate(['bytes' => strlen($whole), 'digest' => hash('sha256', $whole)]);
        $firstDigest = hash('sha256', $first);
        $lastDigest = hash('sha256', $last);

        $this->assertTrue($files->receive($folder, $manifest, 1, $lastDigest, $last));
        $this->assertTrue($files->assemble($folder, $manifest)->isEmpty());
        $this->assertFalse($files->receive($folder, $manifest, 0, $lastDigest, $first));
        $this->assertTrue($files->receive($folder, $manifest, 1, $lastDigest, $last));
        $this->assertTrue($files->receive($folder, $manifest, 0, $firstDigest, $first));

        $path = $files->assemble($folder, $manifest)->get();

        $this->assertSame($manifest->digest, File::hash($path, 'sha256'));
        $this->assertSame($path, $files->assemble($folder, $manifest)->get());
    }

    public function test_checked_parts_with_a_different_whole_digest_do_not_publish_a_bundle(): void
    {
        $files = $this->bundleFiles();
        $folder = $files->openFolder((string) Str::ulid(), (string) Str::ulid());
        $manifest = BundleManifestData::validateAndCreate(['bytes' => 3, 'digest' => hash('sha256', 'one')]);

        $this->assertFalse($files->receive($folder, $manifest, 1, hash('sha256', 'two'), 'two'));
        $this->assertTrue($files->receive($folder, $manifest, 0, hash('sha256', 'two'), 'two'));
        $this->assertFalse($files->receive($folder, $manifest, 0, hash('sha256', 'one'), 'one'));
        $this->assertTrue($files->assemble($folder, $manifest)->isEmpty());
        $this->assertFileDoesNotExist($folder.'/history.bundle');
    }

    public function test_received_parts_and_the_assembled_upload_can_be_removed_separately(): void
    {
        $files = $this->bundleFiles();
        $projectId = (string) Str::ulid();
        $bundleId = (string) Str::ulid();
        $folder = $files->openFolder($projectId, $bundleId);
        File::put("{$folder}/received.bundle", 'verified');
        File::put("{$folder}/part-0", 'verified');
        File::put("{$folder}/history.bundle", 'ready for its reader');

        $files->forgetReceived($projectId, $bundleId);

        $this->assertFileDoesNotExist("{$folder}/received.bundle");
        $this->assertFileDoesNotExist("{$folder}/part-0");
        $this->assertFileExists("{$folder}/history.bundle");
    }

    /**
     * The bundle store in an empty folder for this test.
     */
    private function bundleFiles(): BundleFiles
    {
        $folder = sys_get_temp_dir().'/bundle-files-'.Str::random(8);

        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($folder));

        config(['projects.bundles_folder' => $folder]);

        return $this->domain(BundleFiles::class);
    }
}
