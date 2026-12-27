<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('installer/lib/address-checks.sh')]
final class MachineAddressesScriptTest extends EngineTestCase
{
    public function test_a_service_of_macos_without_sbin_in_its_path_finds_the_address_of_the_machine(): void
    {
        $programs = sys_get_temp_dir().'/journal-programs-'.bin2hex(random_bytes(4));

        File::ensureDirectoryExists($programs);
        $this->addProgram("{$programs}/hostname", 'exit 1');
        $this->addProgram("{$programs}/ifconfig", <<<'SH'
            case ":$PATH:" in *:/sbin:*) echo '	inet 192.168.10.2 netmask 0xffffff00' ;; esac
            SH);

        $script = '. "$1/scripts/lib/machine-network.sh"; machine_network_ip "$1"';
        $found = Process::env(['PATH' => "{$programs}:/usr/bin:/bin"])
            ->run(['/bin/sh', '-euc', $script, 'address', base_path()])
            ->throw();

        File::deleteDirectory($programs);

        $this->assertSame("192.168.10.2\n", $found->output());
    }

    private function addProgram(string $path, string $lines): void
    {
        File::put($path, "#!/bin/sh\n{$lines}\n");
        File::chmod($path, 0o755);
    }
}
