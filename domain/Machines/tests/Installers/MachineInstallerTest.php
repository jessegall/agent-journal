<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Installers;

use Domain\Machines\Installers\MachineInstaller;
use Domain\Machines\Models\MachineOffer;
use Domain\Machines\Tests\Concerns\ConnectsMachines;
use Domain\Machines\Tests\Concerns\EnrollsMachines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MachineInstaller::class)]
final class MachineInstallerTest extends EngineTestCase
{
    use ConnectsMachines;
    use EnrollsMachines;

    public function test_there_is_nothing_to_install_while_no_domain_gives_a_worker(): void
    {
        config(['app.url' => 'https://journal.example']);

        $this->actor();

        $code = $this->offerMachine()->oneTimeCode()->get();

        $this->signOut();

        $script = $this->get("/install/{$code}")->assertOk()->getContent();

        $this->assertStringNotContainsString($code, $script);
    }

    public function test_the_code_of_a_line_for_runs_gives_its_script(): void
    {
        [$offer, $code] = $this->lineOfRuns();

        $script = $this->get("/install/{$code}")->assertOk()->getContent();

        $this->assertSame(strtr($offer->script, ['@CODE@' => escapeshellarg($code)]), $script);
        $this->assertStringNotContainsString('@CODE@', $script);
    }

    public function test_a_line_whose_minutes_are_over_says_so_and_gives_no_program(): void
    {
        [, $code] = $this->lineOfRuns();

        $this->travel(6)->minutes();

        $script = $this->get("/install/{$code}")->assertOk()->getContent();

        $this->assertStringContainsString(__('machines.script_expired'), $script);
        $this->assertStringNotContainsString('journal-machine', $script);
    }

    public function test_a_line_a_machine_met_the_journal_with_says_it_was_used(): void
    {
        [$offer, $code] = $this->lineOfRuns();

        $this->enroll($offer, str_repeat('a', 64));

        $script = $this->get("/install/{$code}")->assertOk()->getContent();

        $this->assertStringContainsString(__('machines.script_used'), $script);
        $this->assertStringNotContainsString('journal-machine', $script);
    }

    /**
     * A line for Runs processes and its code, asked for by the user who is then signed out.
     *
     * @return array{MachineOffer, string}
     */
    private function lineOfRuns(): array
    {
        $this->actor();
        $this->openSecureJournal();

        [, $offer] = $this->offerProcessLine();
        $code = $offer->oneTimeCode()->get();

        $this->signOut();

        return [$offer, $code];
    }
}
