<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests;

use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\DriverProcessOptions;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Support\UploadContainerExtension;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UploadContainerExtension::class)]
final class UploadContainerExtensionTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_container_gets_the_shared_folder_and_those_of_the_agents_inboxes_with_a_file(): void
    {
        $disk = Storage::fake('uploads');
        $member = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $withFile = $this->openInbox('Talk', [$member]);

        $this->openInbox('Empty', [$member]);
        $this->openInbox('Elsewhere', [$this->newActor()]);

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
