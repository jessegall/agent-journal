<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Tests\Support\RecordedDocker;

/**
 * Makes the machine of a script a Mac on which OrbStack runs Docker.
 */
trait RunsOrbStack
{
    /**
     * Starts this version of OrbStack, which opens its socket anew.
     */
    protected function runOrbStack(RecordedDocker $docker, string $version): void
    {
        $this->runOnMac($docker, 'OrbStack');

        $lines = ["#!/bin/sh", "echo 'Version: {$version} (1000)'", "echo 'Commit: 0123456789ab (v{$version})'"];
        $docker->addExecutable('orbctl', implode("\n", $lines)."\n");
    }

    /**
     * Starts this app for Docker on a Mac.
     */
    protected function runOnMac(RecordedDocker $docker, string $app): void
    {
        $docker->addExecutable('uname', "#!/bin/sh\necho Darwin\n");
        $docker->respond(['info', '--format', '{{.OperatingSystem}}'], $app."\n");

        File::ensureDirectoryExists($docker->home.'/.orbstack/run');
        File::append($docker->home.'/.orbstack/run/docker.sock', 'started');
    }
}
