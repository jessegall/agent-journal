<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Installation;

use Illuminate\Support\Facades\File;
use Tests\Deprecated\Support\Installation\MockDocker;
use Tests\Deprecated\Support\Installation\MockHostSupervisor;

final readonly class MockInstallation
{
    public MockDocker $docker;

    private function __construct(private string $folder)
    {
        $this->docker = new MockDocker($this->folder.'/mock');
    }

    public static function contained(): self
    {
        $token = getenv('TEST_TOKEN') ?: 'alone';
        $folder = sys_get_temp_dir()."/installation-{$token}-".bin2hex(random_bytes(6));
        File::makeDirectory($folder.'/mock', 0700, true);

        return new self($folder);
    }

    public function supervisor(): MockHostSupervisor
    {
        $home = (string) realpath((string) getenv('HOME'));
        $scratch = $home.'/.journal-supervisor-'.basename($this->folder);

        return new MockHostSupervisor($this->docker, $scratch);
    }

    public function remove(): void
    {
        File::deleteDirectory($this->folder);
    }
}
