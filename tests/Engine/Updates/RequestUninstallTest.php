<?php

declare(strict_types=1);

namespace Tests\Engine\Updates;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Updates\Commands\RequestUninstall\RequestUninstallCommand;
use App\Engine\Updates\Commands\RequestUpdate\RequestUpdateCommand;
use App\Engine\Updates\Exceptions\UpdateRefused;

#[CommandTest(RequestUninstallCommand::class)]
final class RequestUninstallTest extends EngineTestCase
{
    public function test_an_uninstall_is_written_for_the_updater_and_keeps_docker_when_not_asked(): void
    {
        $folder = $this->updatesFolder('yes');

        $this->dispatch(new RequestUninstallCommand(false));

        $this->assertSame("no\n", file_get_contents("{$folder}/uninstall"));
    }

    public function test_docker_goes_too_when_asked_while_it_holds_nothing_but_the_journal(): void
    {
        $folder = $this->updatesFolder('yes');

        $this->dispatch(new RequestUninstallCommand(true));

        $this->assertSame("yes\n", file_get_contents("{$folder}/uninstall"));
    }

    public function test_docker_stays_when_it_holds_more_than_the_journal_even_when_asked(): void
    {
        $folder = $this->updatesFolder('no');

        $this->dispatch(new RequestUninstallCommand(true));

        $this->assertSame("no\n", file_get_contents("{$folder}/uninstall"));
    }

    public function test_an_uninstall_is_refused_while_an_update_waits_to_run(): void
    {
        $folder = $this->updatesFolder('no');

        $this->dispatch(new RequestUpdateCommand());

        $this->expectException(UpdateRefused::class);

        try {
            $this->dispatch(new RequestUninstallCommand(false));
        } finally {
            $this->assertFileDoesNotExist("{$folder}/uninstall");
        }
    }

    /**
     * A fresh folder for the updater's files, named in the config, where the updater wrote whether Docker holds nothing
     * but the journal.
     */
    private function updatesFolder(string $dockerAlone): string
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config(['journal.updates.folder' => $folder]);

        mkdir($folder, 0777, true);
        file_put_contents("{$folder}/docker-alone", "{$dockerAlone}\n");

        return $folder;
    }
}
