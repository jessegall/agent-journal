<?php

declare(strict_types=1);

namespace Tests\Engine\Storage;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Storage\Commands\ClearStorage\ClearStorageCommand;
use App\Engine\Storage\Enums\StorageKind;
use App\Http\Actions\ReaderActionAddress;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ClearStorageCommand::class)]
final class ClearStorageCommandTest extends EngineTestCase
{
    public function test_an_owner_clears_the_build_cache_whole(): void
    {
        $this->actingOwner();
        $docker = new SeenDocker();
        $docker->buildCacheBytes = 500;
        $this->app->instance(DockerService::class, $docker);

        $address = ReaderActionAddress::withoutRecord(ClearStorageCommand::class, [
            'kind' => StorageKind::BuildCache->value,
        ]);

        $this->post($address)->assertRedirect();

        $this->assertSame([0], $docker->buildCacheCeilings);
    }
}
