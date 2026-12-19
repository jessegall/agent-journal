<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Publishing\Commands\UpdateAgentPublication\UpdateAgentPublicationCommand;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Data\UpdateAgentPublicationData;
use App\Engine\Publishing\Jobs\InstallAgentPublication;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\Bus;

#[CommandTest(UpdateAgentPublicationCommand::class)]
final class UpdateAgentPublicationTest extends EngineTestCase
{
    public function test_a_failure_of_the_newest_delivery_is_recorded_and_one_of_an_older_delivery_is_not(): void
    {
        Bus::fake([InstallAgentPublication::class]);

        $actorId = $this->actor()->getKey();
        $data = CreatePublicationVersionData::from(['files' => []]);

        $this->dispatch(new CreatePublicationVersionCommand($actorId, 0, $data));
        $this->dispatch(new PublishAgentFilesCommand([$actorId]));

        $older = $this->dispatch(new UpdateAgentPublicationCommand($actorId, self::failure(0)))->deliveryFailure;
        $newest = $this->dispatch(new UpdateAgentPublicationCommand($actorId, self::failure(1)))->deliveryFailure;

        $this->assertTrue($older->isEmpty());
        $this->assertSame('disk', $newest->get());
    }

    /**
     * A failure on the disk of the delivery of that number.
     */
    private static function failure(int $requestNumber): UpdateAgentPublicationData
    {
        return UpdateAgentPublicationData::from([
            'requestNumber' => $requestNumber,
            'deliveryFailure' => 'disk',
        ]);
    }
}
