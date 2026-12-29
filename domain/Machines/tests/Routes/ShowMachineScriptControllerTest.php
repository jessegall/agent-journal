<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Routes;

use Domain\Machines\Http\Controllers\ShowMachineScriptController;
use Domain\Machines\Tests\Concerns\OffersProcessLines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowMachineScriptController::class)]
final class ShowMachineScriptControllerTest extends EngineTestCase
{
    use OffersProcessLines;

    public function test_the_script_keeps_the_same_text_while_the_line_lives(): void
    {
        $this->withExceptionHandling();
        $this->actor();
        $this->openSecureJournal();

        [, $offer] = $this->offerProcessLine();

        $this->signOut();

        $this->travel(4)->minutes();

        $first = $this->get("/install/m/{$offer->id}")->assertOk()->getContent();

        $this->assertSame($offer->script, $first);
        $this->assertSame($first, $this->get("/install/m/{$offer->id}")->getContent());

        $this->travel(2)->minutes();

        $this->get("/install/m/{$offer->id}")->assertNotFound();
    }
}
