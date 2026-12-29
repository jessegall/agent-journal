<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Installers;

use Domain\Machines\Installers\MachineInstaller;
use Domain\Machines\Tests\Concerns\ConnectsMachines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MachineInstaller::class)]
final class MachineInstallerTest extends EngineTestCase
{
    use ConnectsMachines;

    public function test_there_is_nothing_to_install_while_no_domain_gives_a_worker(): void
    {
        config(['app.url' => 'https://journal.example']);

        $this->actor();

        $code = $this->offerMachine()->oneTimeCode()->get();

        $this->signOut();

        $script = $this->get("/install/{$code}")->assertOk()->getContent();

        $this->assertStringNotContainsString($code, $script);
    }
}
