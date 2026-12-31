<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use Domain\Machines\Enums\ProgramSystem;
use Domain\Machines\Tests\Concerns\SealsProgram;
use Domain\Terminals\Http\Controllers\ShowFilesProgramController;
use Illuminate\Support\Facades\URL;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowFilesProgramController::class)]
final class ShowFilesProgramControllerTest extends EngineTestCase
{
    use SealsProgram;

    public function test_a_terminal_fetches_the_program_of_its_system_by_the_signed_address(): void
    {
        $program = $this->sealProgram();
        $response = $this->get($this->addressFor(ProgramSystem::MacArm->value))->assertOk();

        $this->assertSame($program->fileOf(ProgramSystem::MacArm), $response->baseResponse->getFile()->getPathname());
    }

    public function test_an_address_nobody_signed_and_an_unknown_system_give_nothing(): void
    {
        $this->withExceptionHandling();
        $this->sealProgram();

        $this->get('/terminal/files-program/mac-arm')->assertForbidden();
        $this->get($this->addressFor('windows'))->assertNotFound();
    }

    /**
     * The address as the script of the terminal gets it.
     */
    private function addressFor(string $system): string
    {
        $until = now()->addMinutes(10);
        $values = ['system' => $system];

        return URL::temporarySignedRoute('terminals.files_program', $until, $values, absolute: false);
    }
}
