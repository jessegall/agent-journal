<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Jobs\InstallAgentPublication;
use App\Http\Controllers\Publishing\PublishAgentFilesController;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PublishAgentFilesController::class)]
final class PublishAgentFilesControllerTest extends EngineTestCase
{
    public function test_a_post_publishes_to_the_agents_it_names_and_goes_back(): void
    {
        Bus::fake([InstallAgentPublication::class]);

        $actorId = $this->actor()->actorId();
        $data = CreatePublicationVersionData::new([]);

        $this->dispatch(new CreatePublicationVersionCommand($actorId, 0, $data));

        $this->from('/skills')->post('/publications', ['actors' => [$actorId]])->assertRedirect('/skills');

        Bus::assertDispatched(
            InstallAgentPublication::class,
            static fn (InstallAgentPublication $job): bool => $job->actorId === $actorId,
        );
    }
}
