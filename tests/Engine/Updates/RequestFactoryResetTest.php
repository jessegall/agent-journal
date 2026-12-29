<?php

declare(strict_types=1);

namespace Tests\Engine\Updates;

use App\Engine\Updates\Commands\RequestFactoryReset\RequestFactoryResetCommand;
use App\Engine\Updates\Commands\RequestUpdate\RequestUpdateCommand;
use App\Engine\Updates\Exceptions\UpdateRefused;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RequestFactoryResetCommand::class)]
final class RequestFactoryResetTest extends EngineTestCase
{
    public function test_a_factory_reset_is_written_for_the_updater(): void
    {
        $folder = $this->updatesFolder();

        $this->dispatch(new RequestFactoryResetCommand());

        $this->assertFileExists("{$folder}/requests/factory-reset");
    }

    public function test_a_factory_reset_is_refused_while_an_update_waits_to_run(): void
    {
        $folder = $this->updatesFolder();

        $this->dispatch(new RequestUpdateCommand());

        $this->expectException(UpdateRefused::class);

        try {
            $this->dispatch(new RequestFactoryResetCommand());
        } finally {
            $this->assertFileDoesNotExist("{$folder}/requests/factory-reset");
        }
    }

    /**
     * A fresh folder for the updater's files, named in the config.
     */
    private function updatesFolder(): string
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config(['journal.updates.folder' => $folder]);

        return $folder;
    }
}
