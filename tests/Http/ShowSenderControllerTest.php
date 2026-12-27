<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Controllers\ShowSenderController;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowSenderController::class)]
final class ShowSenderControllerTest extends EngineTestCase
{
    public function test_a_user_who_is_signed_in_is_known_and_a_visitor_is_not(): void
    {
        $this->actor();
        $this->signOut();

        $this->get('/sender')->assertUnauthorized();
        $this->actingAs($this->newActor())->get('/sender')->assertNoContent();
    }

    public function test_an_agent_is_known_by_the_key_of_its_run_alone(): void
    {
        $tokenHash = DriverRun::hashOf('run-key');

        $this->dispatch(
            new CreateDriverRunCommand($this->actor()->actorId(), 'chat', $tokenHash, StreamJsonDriver::class),
        );

        $this->signOut();

        $this->withToken('run-key')->get('/sender')->assertNoContent();
        $this->withToken('other-key')->get('/sender')->assertUnauthorized();
    }
}
