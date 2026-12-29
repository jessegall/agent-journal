<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Routes;

use Domain\Machines\Enums\ProgramSystem;
use Domain\Machines\Http\Controllers\ShowMachineProgramController;
use Domain\Machines\Tests\Concerns\OffersProcessLines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowMachineProgramController::class)]
final class ShowMachineProgramControllerTest extends EngineTestCase
{
    use OffersProcessLines;

    public function test_a_line_gives_the_program_of_the_system_and_nothing_once_it_ended(): void
    {
        $this->withExceptionHandling();
        $this->actor();
        $this->openSecureJournal();

        $program = $this->sealProgram();

        [, $offer] = $this->offerProcessLine();

        $this->signOut();

        $response = $this->get("/install/m/{$offer->id}/linux-arm")->assertOk();

        $this->assertSame($program->fileOf(ProgramSystem::LinuxArm), $response->baseResponse->getFile()->getPathname());
        $this->get("/install/m/{$offer->id}/windows")->assertNotFound();

        $this->travel(5)->minutes();

        $this->get("/install/m/{$offer->id}/linux-arm")->assertNotFound();
    }

    public function test_a_line_gives_no_program_of_another_version_than_its_script_names(): void
    {
        $this->withExceptionHandling();
        $this->actor();
        $this->openSecureJournal();

        [, $offer] = $this->offerProcessLine();

        $this->signOut();
        $this->sealProgram('1.1.0');

        $this->get("/install/m/{$offer->id}/linux-arm")->assertNotFound();
    }
}
