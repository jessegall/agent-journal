<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests;

use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\DriverProcessOptions;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Support\UploadContainerExtension;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

#[Tests(UploadContainerExtension::class)]
final class UploadContainerExtensionTest extends EngineTestCase
{
    public function test_a_container_gets_the_shared_folder_and_those_of_the_agents_inboxes_with_a_file(): void
    {
        $disk = Storage::fake('uploads');
        $member = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $withFile = $inboxes->create(label: 'Talk', members: [$member]);

        $inboxes->create(label: 'Empty', members: [$member]);
        $inboxes->create(label: 'Elsewhere', members: [$this->newActor()]);

        $message = $inboxes->send($withFile->id, 'Read this', files: UploadedFile::fake()->create('notes.txt', 2));
        $start = new DriverProcessOptions($member->actorId(), 'claude', [], '/projects/scratch');
        $container = new ContainerStart('agent-image', 'agent', ['sleep']);

        $mounts = $this->app->make(UploadContainerExtension::class)->extend($container, $start)->mounts;

        $this->assertSame($withFile->id, $message->inboxId);

        $actual = array_map(static fn (Mount $mount): string => $mount->target, $mounts);

        $this->assertSame(
            ['/uploads/shared', "/uploads/inboxes/{$withFile->id}"],
            $actual,
        );

        $this->assertTrue($disk->directoryExists('shared'));
    }
}
