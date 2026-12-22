<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Dto\LockedFile;
use App\Drivers\Exceptions\LockedFileMismatch;
use App\Drivers\LockedFileSource;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(LockedFileSource::class)]
final class LockedFileSourceTest extends EngineTestCase
{
    /**
     * The url.
     */
    private const string URL = 'https://downloads.test/locked.bin';

    /**
     * The bytes.
     */
    private const string BYTES = 'the bytes the lock was written from';

    public function test_a_download_with_the_locked_digest_is_kept(): void
    {
        Http::fake([self::URL => Http::response(self::BYTES)]);

        $path = $this->path();

        $this->app->make(LockedFileSource::class)->fetch($this->lockedFile(), $path);

        $this->assertSame(self::BYTES, File::get($path));
    }

    public function test_a_download_with_another_digest_is_refused_and_removed(): void
    {
        Http::fake([self::URL => Http::response('other bytes')]);

        $path = $this->path();

        $this->assertThrows(
            fn () => $this->app->make(LockedFileSource::class)->fetch($this->lockedFile(), $path),
            LockedFileMismatch::class,
        );
        $this->assertFileDoesNotExist($path);
    }

    public function test_a_file_with_the_locked_digest_already_there_is_not_downloaded_again(): void
    {
        Http::fake();

        $path = $this->path();

        File::ensureDirectoryExists(dirname($path));

        File::put($path, self::BYTES);

        $this->app->make(LockedFileSource::class)->fetch($this->lockedFile(), $path);

        Http::assertNothingSent();
    }

    /**
     * The lock of the bytes the tests serve.
     */
    private function lockedFile(): LockedFile
    {
        $digest = hash('sha256', self::BYTES);

        return LockedFile::of(self::URL, 'locked.bin', 'sha256', $digest);
    }

    /**
     * Where a test puts the downloaded file.
     */
    private function path(): string
    {
        return storage_path('framework/testing/locked-files/'.$this->name().'/locked.bin');
    }
}
