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
        $found = $this->networkAddressWith([
            'ip' => 'exit 1',
            'ifconfig' => <<<'SH'
                case ":$PATH:" in *:/sbin:*) echo '	inet 192.168.10.2 netmask 0xffffff00' ;; esac
                SH,
        ]);

        $this->assertSame("192.168.10.2\n", $found);
    }

    public function test_a_server_is_reached_at_the_address_it_goes_out_by_and_not_at_one_of_docker(): void
    {
        $found = $this->networkAddressWith([
            'ip' => <<<'SH'
                echo '1.1.1.1 via 192.168.10.1 dev eth0  src 192.168.10.7 uid 0'
                SH,
            'ifconfig' => <<<'SH'
                echo '          inet addr:172.23.0.1  Bcast:172.23.255.255  Mask:255.255.0.0'
                echo '          inet addr:192.168.10.7  Bcast:192.168.10.255  Mask:255.255.255.0'
                SH,
        ]);

        $this->assertSame("192.168.10.7\n", $found);
    }

    public function test_a_machine_that_cannot_say_its_way_out_is_read_as_alpine_writes_it(): void
    {
        $found = $this->networkAddressWith([
            'ip' => 'exit 1',
            'ifconfig' => <<<'SH'
                echo '          inet addr:192.168.10.7  Bcast:192.168.10.255  Mask:255.255.255.0'
                SH,
        ]);

        $this->assertSame("192.168.10.7\n", $found);
    }

    /**
     * What the door on the own network opens at, on a machine with these programs and no list from hostname.
     *
     * @param  array<string, string>  $commands  the lines of each program, by its name
     * @return string
     */
    private function networkAddressWith(array $commands): string
    {
        $programs = sys_get_temp_dir().'/journal-programs-'.bin2hex(random_bytes(4));

        File::ensureDirectoryExists($programs);

        foreach (['hostname' => 'exit 1', ...$commands] as $name => $lines) {
            $this->addProgram("{$programs}/{$name}", $lines);
        }

        $script = '. "$1/scripts/lib/machine-network.sh"; machine_network_ip "$1"';
        $found = Process::env(['PATH' => "{$programs}:/usr/bin:/bin"])
            ->run(['/bin/sh', '-euc', $script, 'address', base_path()])
            ->throw();

        File::deleteDirectory($programs);

        return $found->output();
    }

    private function addProgram(string $path, string $lines): void
    {
        File::put($path, "#!/bin/sh\n{$lines}\n");
        File::chmod($path, 0o755);
    }
}
