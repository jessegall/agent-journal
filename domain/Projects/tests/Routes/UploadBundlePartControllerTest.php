<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use Domain\Projects\Http\Controllers\UploadBundlePartController;
use Domain\Projects\Tests\Support\SeedsBundles;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UploadBundlePartController::class)]
final class UploadBundlePartControllerTest extends EngineTestCase
{
    use SeedsBundles;

    public function test_only_the_source_can_upload_a_part_with_the_matching_checksum_and_can_retry_it(): void
    {
        $bundle = $this->branchBundle();
        $path = $this->bundleAddress($bundle).'/parts/0';
        $files = $this->isolateBundles();
        $folder = $files->openFolder($bundle->projectId, $bundle->id);
        $bytes = 'branch bundle bytes';
        $digest = hash('sha256', $bytes);
        $headers = ['HTTP_X_JOURNAL_SIZE' => strlen($bytes), 'HTTP_X_JOURNAL_BUNDLE_SHA256' => $digest];

        $this->withExceptionHandling();

        $reader = [...$headers, 'HTTP_AUTHORIZATION' => 'Bearer '.self::READER_KEY];

        $this->call('POST', $path, server: $reader, content: $bytes)->assertNotFound();

        $headers['HTTP_AUTHORIZATION'] = 'Bearer '.self::SOURCE_KEY;

        $this->call('POST', $path, server: $headers, content: $bytes)->assertConflict();

        $headers['HTTP_X_JOURNAL_SHA256'] = $digest;

        $this->call('POST', $path, server: $headers, content: $bytes)->assertNoContent();
        $this->call('POST', $path, server: $headers, content: $bytes)->assertNoContent();

        $this->assertFileExists($folder.'/part-0');
    }
}
