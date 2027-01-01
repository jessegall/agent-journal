<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\ImageListing;
use App\Engine\Options\Some;
use App\Engine\Sessions\ImageStorage;
use App\Engine\Storage\Commands\ClearStorage\ClearStorageCommand;
use App\Engine\Storage\Enums\StorageKind;
use App\Engine\Storage\StorageReport;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ImageStorage::class)]
final class ImageStorageTest extends EngineTestCase
{
    public function test_clearing_removes_unused_images_and_the_page_counts_what_stayed(): void
    {
        $docker = new SeenDocker();
        $docker->listedImages = [
            new ImageListing('sha256:unused', 1, 30, 0, new Some(['alpine:3.21'])),
            new ImageListing('sha256:used', 2, 7, 0, new Some(['golang:1.25'])),
        ];
        $docker->startContainer(ContainerStart::shortLived('sha256:used', new EnvironmentVariableBag(), []));
        $this->app->instance(DockerService::class, $docker);

        $this->app->make(ImageStorage::class)->storageShares();
        $this->dispatch(new ClearStorageCommand(StorageKind::Images));

        $this->assertSame([], $docker->removedImages);
        $this->travel(1)->hours();

        $this->dispatch(new ClearStorageCommand(StorageKind::Images));

        $this->assertSame(['alpine:3.21'], $docker->removedImages);
        $this->assertSame(7, $this->app->make(StorageReport::class)->bytesByKind()[StorageKind::Images->value]);
    }
}
