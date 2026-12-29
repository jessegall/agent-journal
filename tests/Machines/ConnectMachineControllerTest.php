<?php

declare(strict_types=1);

namespace Tests\Machines;

use Domain\Machines\Http\Controllers\ConnectMachineController;
use Domain\Machines\Tests\Concerns\ConnectsMachines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ConnectMachineController::class)]
final class ConnectMachineControllerTest extends EngineTestCase
{
    use ConnectsMachines;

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
