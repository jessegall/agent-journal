<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use Domain\Terminals\Http\Controllers\OpenMachineSnapshotController;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OpenMachineSnapshotController::class)]
final class OpenMachineSnapshotControllerTest extends EngineTestCase
{
    use OffersMachines;
    use StartsTerminalChats;

    public function test_only_the_machine_run_can_open_an_upload_for_its_project(): void
    {
        $parent = $this->startedChat();
        $machine = $this->onlineMachine();
        $start = $this->startOnMachine($machine, $parent);
        $this->asActor($parent->actorId, fn () => $this->dispatch($start));

        $source = MachineAgent::query()->sole();

        $this->postJson('/machines/snapshots')->assertUnauthorized();
        $this->withToken($source->startData()->token)->postJson('/machines/snapshots', ['projectId' => 'other'])
            ->assertOk()->assertJsonPath('projectId', $source->project_id)->assertJsonStructure(['bundleId', 'branch']);
    }
}
