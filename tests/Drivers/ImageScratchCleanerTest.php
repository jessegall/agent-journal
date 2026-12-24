<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\ImageScratchCleaner;
use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ImageScratchCleaner::class)]
final class ImageScratchCleanerTest extends EngineTestCase
{
    public function test_the_build_folder_of_a_recipe_not_used_for_a_day_goes_and_one_in_use_stays(): void
    {
        foreach (['old' => 25, 'used' => 23] as $name => $hours) {
            $folder = storage_path("app/agent-images/claude/test-{$name}");

            File::ensureDirectoryExists($folder);
            File::put("{$folder}/Dockerfile", 'FROM scratch');

            touch("{$folder}/Dockerfile", now()->subHours($hours)->getTimestamp());
        }

        $this->app->make(ImageScratchCleaner::class)();

        $this->assertDirectoryDoesNotExist(storage_path('app/agent-images/claude/test-old'));
        $this->assertDirectoryExists(storage_path('app/agent-images/claude/test-used'));

        File::deleteDirectory(storage_path('app/agent-images/claude/test-used'));
    }

    public function test_a_scratch_folder_older_than_an_hour_is_removed_and_a_newer_one_stays(): void
    {
        $old = storage_path('app/agent-images/staging/old-build');
        $new = storage_path('framework/docker-contexts/new-build');

        File::ensureDirectoryExists($old);
        File::ensureDirectoryExists($new);

        touch($old, now()->subHours(2)->getTimestamp());

        $this->app->make(ImageScratchCleaner::class)();

        $this->assertDirectoryDoesNotExist($old);
        $this->assertDirectoryExists($new);

        File::deleteDirectory($new);
    }
}
