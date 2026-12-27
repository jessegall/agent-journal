<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Installers;

use Domain\Terminals\Installers\MachineInstaller;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Domain\Terminals\Tests\Concerns\ReportsMachineNetwork;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MachineInstaller::class)]
final class MachineInstallerTest extends EngineTestCase
{
    use OffersMachines;
    use ReportsMachineNetwork;

    public function test_a_valid_line_downloads_the_posix_script_before_sign_in(): void
    {
        config(['app.url' => 'https://journal.example']);
        $this->actor();
        $code = $this->offerMachine()->oneTimeCode()->get();
        $this->signOut();

        $response = $this->get("/install/{$code}")->assertOk();
        $script = $response->getContent();

        $this->assertStringStartsWith('#!/bin/sh', $script);
        $this->assertStringContainsString("local line='{$code}' pin=\n", $script);
        $this->assertStringContainsString("\"\$pin\" 'https://journal.example' > ", $script);
        $this->assertDoesNotMatchRegularExpression('/^[^#\']*@[A-Z_]+@/m', $script);
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }

    public function test_on_the_home_network_the_script_holds_both_addresses_and_the_certificate(): void
    {
        $this->openMachineNetwork();
        $pin = $this->reportMachineNetwork();
        $code = $this->offerMachine()->oneTimeCode()->get();

        $script = $this->get("/install/{$code}")->assertOk()->getContent();

        $this->assertStringContainsString("local line='{$code}' pin='{$pin}'", $script);
        $this->assertStringContainsString("'https://Ada.local:54719' 'https://192.168.10.2:54719' > ", $script);
    }

    public function test_a_line_no_longer_connects_after_it_expires(): void
    {
        $this->actor();
        $code = $this->offerMachine()->oneTimeCode()->get();
        $this->travel(5)->minutes();
        $this->signOut();

        $script = $this->get("/install/{$code}")->assertOk()->getContent();

        $this->assertStringNotContainsString('machines/connect', $script);
        $this->assertStringContainsString(escapeshellarg(__('core.installer.expired')), $script);
    }
}
