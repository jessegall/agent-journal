<?php

declare(strict_types=1);

namespace Tests\Support\Installation;

use Illuminate\Support\Facades\File;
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
        $this->writeReservation($instance);
        $this->configureStandIns($instance);
    }

    public function register(string $manager): Process
    {
        $run = $this->command('register.sh', $manager);
        $run->run();

        return $run;
    }

    public function launch(): Process
    {
        $run = $this->command('register.sh', 'foreground');
        $run->start();
        $run->waitUntil(fn (string $type, string $text) => $type === Process::OUT && trim($text) !== '');

        return $run;
    }

    public function run(): Process
    {
        $run = $this->command('run.sh');
        $run->run();

        return $run;
    }

    public function useManager(string $manager): void
    {
        $this->writePrivate($this->instance().'/manager', __DIR__.'/bin/'.$manager);
    }

    public function stage(string $stage): void
    {
        $this->writePrivate($this->instance().'/state/stage', $stage);
    }

    public function reading(string $name): string
    {
        return trim(File::get($this->instance().'/state/'.$name));
    }

    public function setStandIn(string $name, string $value = ''): void
    {
        File::put($this->docker->folder.'/'.$name, $value);
    }

    /** @return list<list<string>> */
    public function managerCalls(string $manager): array
    {
        $bytes = File::get($this->docker->folder.'/'.$manager.'-arguments');
        $calls = explode("\0\0", rtrim($bytes, "\0"));

        return array_map(fn (string $call) => explode("\0", $call), $calls);
    }

    public function managerStatuses(string $manager): string
    {
        return trim(File::get($this->docker->folder.'/'.$manager.'-status'));
    }

    public function remove(): void
    {
        File::deleteDirectory($this->home);
    }

    private function installScripts(): void
    {
        foreach (File::files(base_path('scripts/supervisor')) as $file) {
            $destination = $this->generation.'/'.$file->getFilename();
            File::copy($file->getPathname(), $destination);
            chmod($destination, $file->getExtension() === 'sh' ? 0700 : 0600);
        }
    }

    private function makePrivateFolders(string $instance): void
    {
        foreach ([$this->reservation, $this->generation, $instance.'/state', $instance.'/docker-config'] as $directory) {
            File::makeDirectory($directory, 0700, true);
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

    private function configureStandIns(string $instance): void
    {
        $this->writePrivate($instance.'/home', $this->home);
        $this->writePrivate($instance.'/linger', 'yes');
        $this->writePrivate($instance.'/login-manager', __DIR__.'/bin/loginctl');
        $this->writePrivate($instance.'/docker', __DIR__.'/bin/docker');
        $this->writePrivate($instance.'/endpoint', 'unix:///run/mock/docker.sock');
        $this->writePrivate($instance.'/docker-config/stand-in', $this->docker->folder);
        $this->setStandIn('engine-id', "enrolled-engine\n");
        $this->setStandIn('supervisor-manager');
        $this->setStandIn('supervisor-executable', $this->generation.'/run.sh');
        $this->setStandIn('supervisor-reservation', $this->reservation);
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
