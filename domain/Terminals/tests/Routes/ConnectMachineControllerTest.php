<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use Domain\Terminals\Http\Controllers\ConnectMachineController;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ConnectMachineController::class)]
final class ConnectMachineControllerTest extends EngineTestCase
{
    use OffersMachines;

    public function test_the_machine_confirms_and_connects_without_a_browser_session(): void
    {
        $this->actor();
        $machine = $this->offerMachine();
        $input = $this->input($machine->oneTimeCode()->get());
        $this->signOut();

        $this->postJson('/machines/connect', $input)->assertCreated()
            ->assertJsonPath('id', $machine->id)
            ->assertJsonMissingPath('keyDigest');

        $this->postJson('/machines/connect', $input)->assertGone();
    }

    public function test_a_machine_connects_while_another_from_the_same_address_reports(): void
    {
        $this->actor();
        $input = $this->input($this->offerMachine()->oneTimeCode()->get());
        $this->signOut();
        $this->withExceptionHandling();

        foreach (range(1, 12) as $report) {
            $this->postJson('/machines/next', ['number' => $report])->assertUnprocessable();
        }

        $this->postJson('/machines/connect', $input)->assertCreated();
    }

    public function test_guessed_and_expired_lines_receive_the_same_answer(): void
    {
        $this->actor();
        $code = $this->offerMachine()->oneTimeCode()->get();
        $this->travel(10)->minutes();
        $this->signOut();

        $expired = $this->postJson('/machines/connect', $this->input($code))->assertGone();

        $this->postJson('/machines/connect', $this->input('000000000000'))->assertGone()
            ->assertExactJson($expired->json());
    }

    public function test_the_worker_must_confirm_on_its_machine(): void
    {
        $this->actor();
        $machine = $this->offerMachine();
        $input = $this->input($machine->oneTimeCode()->get());
        $input['accepted'] = false;
        $this->signOut();
        $this->withExceptionHandling();

        $this->postJson('/machines/connect', $input)->assertUnprocessable()
            ->assertJsonValidationErrors(['accepted']);
        $this->assertTrue($machine->fresh()->oneTimeCode()->isDefined());
    }

    /**
     * The signed-in user's machine has made its key and agreed to connect.
     *
     * @return array{code: string, name: string, keyDigest: string, accepted: bool}
     */
    private function input(string $code): array
    {
        return [
            'code' => $code,
            'name' => 'Laptop 2',
            'keyDigest' => hash('sha256', 'fixture-key'),
            'accepted' => true,
        ];
    }
}
