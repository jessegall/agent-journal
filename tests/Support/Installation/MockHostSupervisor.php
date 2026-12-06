<?php

declare(strict_types=1);

namespace Tests\Support\Installation;

use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Process;

final readonly class MockHostSupervisor
{
    public const string ID = '22222222222222222222222222222222';

    public string $reservation;

    public string $generation;

    public function __construct(private MockDocker $docker, public string $home)
    {
        $instance = $this->home.'/.local/share/agent-journal-host/instances/'.self::ID;
        $this->reservation = $this->home.'/engine registry/orchard & "%$@ID@';
        $this->generation = $instance.'/policy/first';
        $this->makePrivateFolders($instance);
        $this->installScripts();
        $this->installMocks();
        $this->writeReservation($instance);
        $this->configureMocks($instance);
    }

    public function register(string $initSystem): Process
    {
        $run = $this->command('register.sh', $initSystem);
        $run->run();

        return $run;
    }

    public function start(): Process
    {
        $run = $this->command('register.sh', 'foreground');
        $run->start();

        if (! $run->waitUntil(fn (string $type, string $text) => $type === Process::OUT && trim($text) !== '')) {
            throw new RuntimeException($run->getErrorOutput());
        }

        return $run;
    }

    public function run(): Process
    {
        $run = $this->command('run.sh');
        $run->run();

        return $run;
    }

    public function useInitSystem(string $initSystem): void
    {
        $this->writePrivate($this->instance().'/init-system', $this->home.'/bin/'.$initSystem);
    }

    public function stage(string $stage): void
    {
        $this->writePrivate($this->instance().'/state/stage', $stage);
    }

    /** @param array<string, string> $services */
    public function admitRuntime(array $services): void
    {
        $state = $this->instance().'/state';
        File::makeDirectory($state.'/services', 0700);
        $this->writePrivate($this->generation.'/runtime.env', '');
        $this->writePrivate($state.'/runtime-ready', 'ready');
        $config = json_encode(['services' => array_fill_keys(array_keys($services), [])], JSON_THROW_ON_ERROR);
        $this->writePrivate($state.'/runtime-config', $config);
        $this->setMockFile('runtime-config', $config);
        $this->setMockFile('runtime-services', implode("\n", array_keys($services)));

        foreach ($services as $service => $spec) {
            $this->writePrivate($state.'/services/'.$service, $spec);
        }
    }

    public function candidate(string $id, string $spec): void
    {
        $state = $this->instance().'/state';
        $folder = $state.'/candidates';
        File::ensureDirectoryExists($folder, 0700);
        $this->writePrivate($state.'/retained-containers', '');
        $this->writePrivate($folder.'/'.$id, $spec);
    }

    public function reading(string $name): string
    {
        return trim(File::get($this->instance().'/state/'.$name));
    }

    public function setMockFile(string $name, string $value = ''): void
    {
        File::put($this->docker->folder.'/'.$name, $value);
    }

    /** @return list<list<string>> */
    public function initSystemCalls(string $initSystem): array
    {
        $bytes = File::get($this->docker->folder.'/'.$initSystem.'-arguments');
        $calls = explode("\0\0", rtrim($bytes, "\0"));

        return array_map(fn (string $call) => explode("\0", $call), $calls);
    }

    public function initSystemStatus(string $initSystem): string
    {
        return trim(File::get($this->docker->folder.'/'.$initSystem.'-status'));
    }

    public function remove(): void
    {
        File::deleteDirectory($this->home);
    }

    private function installScripts(): void
    {
        $source = base_path('scripts/supervisor');

        foreach (File::allFiles($source) as $file) {
            $destination = $this->generation.'/'.$file->getRelativePathname();
            File::copy($file->getPathname(), $destination);
            chmod($destination, $file->getExtension() === 'sh' ? 0700 : 0600);
        }
    }

    private function installMocks(): void
    {
        foreach (['engine', 'loginctl', 'systemctl', 'launchctl', 'lib/init-system.sh'] as $name) {
            $destination = $this->home.'/bin/'.$name;
            File::copy(__DIR__.'/bin/'.$name, $destination);
            chmod($destination, 0700);
        }
    }

    private function makePrivateFolders(string $instance): void
    {
        $folders = [
            $this->reservation,
            $this->generation.'/lib',
            $instance.'/state',
            $instance.'/docker-config',
            $this->home.'/bin/lib',
        ];

        foreach ($folders as $folder) {
            File::makeDirectory($folder, 0700, true);
        }
    }

    private function writeReservation(string $instance): void
    {
        $this->writePrivate($this->reservation.'/owner', (string) posix_geteuid());
        $this->writePrivate($this->reservation.'/instance', $instance);
        $this->writePrivate($this->reservation.'/project', 'orchard');
        $this->writePrivate($this->reservation.'/engine', 'enrolled-engine');
        $this->writePrivate($instance.'/id', self::ID);
        $this->writePrivate($instance.'/active', 'first');
        $this->writePrivate($instance.'/state/desired', 'first');
        $this->writePrivate($instance.'/state/stage', 'ready');
    }

    private function configureMocks(string $instance): void
    {
        $this->writePrivate($instance.'/home', $this->home);
        $this->writePrivate($instance.'/linger', 'yes');
        $this->writePrivate($instance.'/login-service', $this->home.'/bin/loginctl');
        $this->writePrivate($instance.'/docker', $this->home.'/bin/engine');
        $this->writePrivate($instance.'/endpoint', 'unix:///run/mock/docker.sock');
        $this->writePrivate($instance.'/docker-config/mock-folder', $this->docker->folder);
        $this->setMockFile('engine-id', "enrolled-engine\n");
        $this->setMockFile('supervisor-init-system');
        $this->setMockFile('supervisor-executable', $this->generation.'/run.sh');
        $this->setMockFile('supervisor-reservation', $this->reservation);
    }

    private function instance(): string
    {
        return dirname($this->generation, 2);
    }

    private function writePrivate(string $path, string $contents): void
    {
        File::put($path, $contents."\n");
        chmod($path, 0600);
    }

    private function command(string $script, string ...$arguments): Process
    {
        $executable = $this->generation.'/'.$script;
        $command = [$executable, $this->reservation, ...$arguments];
        $environment = ['HOME' => $this->home, ...$this->docker->environment()];

        return new Process($command, $this->home, $environment);
    }
}
