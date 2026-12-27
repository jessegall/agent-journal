<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use Domain\Terminals\Http\Controllers\ShowMachineLineController;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowMachineLineController::class)]
final class ShowMachineLineControllerTest extends EngineTestCase
{
    use OffersMachines;

    public function test_a_valid_line_downloads_the_posix_script_before_sign_in(): void
    {
        $this->actor();
        $code = $this->offerMachine()->oneTimeCode()->get();
        $this->signOut();

        $response = $this->get('/connect/'.$code)->assertOk();

        $this->assertStringStartsWith('#!/bin/sh', $response->getContent());
        $this->assertStringContainsString('/machines/connect', $response->getContent());
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }

    public function test_a_line_no_longer_downloads_the_script_after_it_expires(): void
    {
        $this->actor();
        $code = $this->offerMachine()->oneTimeCode()->get();
        $this->travel(10)->minutes();
        $this->signOut();
        $this->withExceptionHandling();

        $this->get('/connect/'.$code)->assertGone();
        $this->get('/connect/000000000000')->assertGone();
    }
}
