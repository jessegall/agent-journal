<?php

declare(strict_types=1);

namespace App\Hosts;

use App\Agents\ContainerManifest;
use App\Agents\Drivers\Setup\DriverProfileRegistry;
use App\Files\ManifestMount;
use App\Hosts\Protocol\Payloads\HostContainerRunPayload;
use App\Hosts\Protocol\Payloads\HostContainerRunResultPayload;
use Illuminate\Container\Attributes\Config;

/**
 * The checks a built driver image passes before any start runs on it, as build.sh's protected start check: journal-init
 * starts the executor as its own user, listening where the agent host reaches it. A Codex image is also checked for
 * its driver user's login shell being the shell bridge, since Codex runs the model's commands there.
 */
final readonly class DriverImageChecks
{
    /**
     * The executor's user, who owns the socket every part of a supervised run reaches the container through.
     */
    public const string EXECUTOR_USER = '10002';

    private const string EXECUTOR_SOCKET_OWNER = 'stat -c %u /run/journal-exec/exec.sock';

    private const string LOGIN_SHELL_OF_DRIVER_USER = 'getent passwd 10001 | cut -d: -f7';

    private const string INIT = '/opt/journal/bin/journal-init';

    private const string BRIDGE = '/opt/journal/shell/bash';

    private const int OUTPUT_LIMIT = 256;

    private const int DEADLINE_MS = 60_000;

    private const array NO_BUDGETS = [
        'cpuCores' => 0,
        'memoryBytes' => 0,
        'memorySwapBytes' => 0,
        'processes' => 0,
        'openFiles' => 0,
    ];

    public function __construct(
        private DriverProfileRegistry $profiles,
        #[Config('journal.agents.development_binaries')]
        private string $developmentBinaries,
    ) {}

    /**
     * The checks of the image built from the driver folder, one result expected for each, in order.
     *
     * @return list<HostContainerRunPayload>
     */
    public function of(string $image, string $folder): array
    {
        $checks = [$this->run($image, ['/bin/sh', '-c', self::EXECUTOR_SOCKET_OWNER])];

        if ($this->profiles->ofFamily(basename($folder))->runsCommandsInLoginShell()) {
            $checks[] = $this->run($image, ['/bin/sh', '-c', self::LOGIN_SHELL_OF_DRIVER_USER]);
        }

        return $checks;
    }

    /**
     * Whether the results are one passing result for each check: exit 0, in time, whole, and printing only what the
     * check expects, with at most its trailing newline: the executor's user, then the shell bridge.
     *
     * @param  list<HostContainerRunPayload>  $checks
     * @param  list<HostContainerRunResultPayload>  $results
     */
    public function pass(array $checks, array $results): bool
    {
        $expected = array_slice([self::EXECUTOR_USER, self::BRIDGE], 0, count($checks));

        if (count($results) !== count($checks)) {
            return false;
        }

        return array_all($results, fn (HostContainerRunResultPayload $result, int $index) => $this->passes(
            $result,
            $expected[$index],
        ));
    }

    private function passes(HostContainerRunResultPayload $result, string $expected): bool
    {
        $printed = str_ends_with($result->stdout, "\n") ? substr($result->stdout, 0, -1) : $result->stdout;
        $isWhole = ! $result->isTimedOut && ! $result->isTruncated;

        return $result->exitCode === 0 && $isWhole && $printed === $expected;
    }

    /**
     * @param  list<string>  $command
     */
    private function run(string $image, array $command): HostContainerRunPayload
    {
        return HostContainerRunPayload::from([
            'manifest' => [
                'name' => '',
                'image' => $image,
                'user' => '0:0',
                'workdir' => '/',
                'entrypoint' => [],
                'isReadOnlyRoot' => true,
                'capabilities' => ['SETUID', 'SETGID', 'SETPCAP'],
                'blocksNewPrivileges' => false,
                'network' => 'none',
                'networkLabels' => [],
                // A check runs the executables a session runs, the checkout's builds on a development machine too.
                'mounts' => array_map(
                    fn (ManifestMount $mount) => $mount->protocolData(),
                    ContainerManifest::developmentBinaryMounts($this->developmentBinaries),
                ),
                'tmpfs' => [['target' => '/run/journal-exec', 'options' => 'uid=10002,gid=10001,mode=0750,size=1m']],
                'volumes' => [],
                'labels' => [],
                'budgets' => self::NO_BUDGETS,
                'securityOptions' => ['seccomp' => '', 'apparmor' => ''],
                'isAttachable' => false,
                'takesInput' => false,
                'restart' => 'no',
                'preparations' => [],
            ],
            'command' => [self::INIT, '--', ...$command],
            'environment' => [],
            'input' => null,
            'inputSecret' => null,
            'outputLimit' => self::OUTPUT_LIMIT,
            'deadlineMs' => self::DEADLINE_MS,
        ]);
    }
}
