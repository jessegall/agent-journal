<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Publishing\Jobs\InstallAgentPublication;
use App\Engine\Publishing\Models\AgentPublication;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InstallAgentPublication::class)]
final class InstallAgentPublicationTest extends EngineTestCase
{
    public function test_a_failed_delivery_keeps_the_version_in_use_and_trying_again_delivers_it(): void
    {
        $root = sys_get_temp_dir().'/publishing-'.Str::random(8);
        $blocked = "{$root}-blocked";

        File::put($blocked, 'not a folder');

        config(['journal.publishing.root' => $root]);

        $actorId = $this->actor()->actorId();

        $this->app->call([new InstallAgentPublication($actorId, 0), 'handle']);

        $firstDigest = $this->publicationOf($actorId)->selectedDigest()->get();

        Bus::fake([InstallAgentPublication::class]);

        $this->dispatch(new PublishAgentFilesCommand([$actorId]));

        config(['journal.publishing.root' => $blocked]);
        $this->forgetSharedServices();

        $this->app->call([new InstallAgentPublication($actorId, 1), 'handle']);

        $failed = $this->publicationOf($actorId);

        config(['journal.publishing.root' => $root]);
        $this->forgetSharedServices();

        $this->app->call([new InstallAgentPublication($actorId, 1), 'handle']);

        $retried = $this->publicationOf($actorId);

        File::deleteDirectory($root);
        File::delete($blocked);

        $this->assertTrue($failed->delivery_failure->isDefined());
        $this->assertSame($firstDigest, $failed->selectedDigest()->get());
        $this->assertTrue($retried->delivery_failure->isEmpty());
        $this->assertSame($firstDigest, $retried->selectedDigest()->get());
    }

    /**
     * The actor's publication as it is now.
     */
    private function publicationOf(string $actorId): AgentPublication
    {
        return AgentPublication::query()->forActor($actorId)->firstOrFail();
    }
}
