<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Installation;

use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Process;
use Tests\Deprecated\Support\Installation\MockDocker;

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

    /** @return array<string, string> */
    public function dockerEnvironment(): array
    {
        return $this->docker->environment();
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

        foreach ($services as $service => $specification) {
            $this->writePrivate($state.'/services/'.$service, $specification);
        }
    }

    public function observeIn(string $folder): void
    {
        $this->writePrivate($this->instance().'/status-folder', $folder);
        $this->writePrivate($this->generation.'/tools-image', 'sha256:'.str_repeat('e', 64));
        $config = json_encode(['services' => ['app' => ['restart' => 'unless-stopped']]], JSON_THROW_ON_ERROR);
        $this->writePrivate($this->instance().'/state/runtime-config', $config);
        $this->setMockFile('runtime-config', $config);
    }

    public function candidate(string $id, string $specification): void
    {
        $state = $this->instance().'/state';
        $folder = $state.'/candidates';
        File::ensureDirectoryExists($folder, 0700);
        $this->writePrivate($state.'/retained-containers', '');
        $this->writePrivate($folder.'/'.$id, $specification);
    }

    public function admitServiceContainer(string $service, string $id): void
    {
        $inventory = $this->instance().'/state/services';

        if (File::exists($inventory.'/'.$service)) {
            $this->writePrivate($inventory.'/'.$service.'-id', $id);
        }
    }

    public function enrollRelease(string $installed, string $tip): void
    {
        $instance = $this->instance();
        $this->writePrivate($this->generation.'/repository', 'https://journal.example/releases.git');
        $this->writePrivate($this->generation.'/branch', 'version-6');
        $this->writePrivate($instance.'/git', $this->home.'/bin/supervisor-git');
        $this->writePrivate($instance.'/state/installed-commit', $installed);
        $this->writePrivate($instance.'/state/database-baseline', $installed);
        $this->writePrivate($instance.'/state/database-identity', 'enrolled-database');
        $this->setMockFile('release-tip', $tip);
        $this->setMockFile('release-fetched', $tip);
    }

    public function gitCalls(): string
    {
        return File::get($this->docker->folder.'/git-calls.log');
    }

    /** @param array<string, string> $inputs */
    public function enrollBuilds(array $inputs): void
    {
        $instance = $this->instance();
        $folder = $this->generation.'/builds';
        File::makeDirectory($folder, 0700);
        $this->writePrivate($this->generation.'/tools-image', 'sha256:'.str_repeat('f', 64));
        $recipe = 'FROM scratch';
        $recipeId = self::blobId($recipe."\n");

        foreach (['app' => 'app', 'share' => 'domain/Sharing', 'web' => 'resources'] as $service => $path) {
            $policy = $folder.'/'.$service;
            File::makeDirectory($policy, 0700);
            $this->writePrivate($policy.'/Dockerfile', $recipe);
            $this->writePrivate($policy.'/inputs', $path);
            $manifest = $recipeId."\n";

            foreach ($inputs as $name => $id) {
                if (str_starts_with($name, $path.'/')) {
                    $manifest .= $id."\t".$name."\n";
                }
            }

            $this->writePrivate($instance.'/state/build-'.$service, self::blobId($manifest));
            $this->writePrivate($instance.'/state/image-'.$service, 'sha256:'.str_repeat('a', 64));
        }
    }

    private static function blobId(string $bytes): string
    {
        return sha1('blob '.strlen($bytes)."\0".$bytes);
    }

    public function admitExport(string $project, string $id, string $source, string $receipt = ''): void
    {
        $instance = $this->instance();
        $grant = $instance.'/grants/'.$id;
        File::makeDirectory($grant, 0700, true);
        chmod(dirname($grant), 0700);
        $this->writePrivate($instance.'/installation', $this->generation);
        $this->writePrivate($instance.'/export-mounts', $instance);
        $this->writePrivate($grant.'/project', $project);
        $this->writePrivate($grant.'/source', $source);
        $this->writePrivate($grant.'/destination', '/srv/journal/project-exports/'.$id);
        $this->writePrivate($grant.'/identity', $this->identity($source));

        if ($receipt !== '') {
            $this->writePrivate($grant.'/receipt', $receipt);
        }

        $this->requestExport($project, $id);
    }

    public function requestExport(string $project, string $id): void
    {
        $this->writePrivate($this->instance().'/state/export-request', $project."\n".$id);
    }

    public function enrollExportLock(): string
    {
        $instance = $this->instance();
        $state = $instance.'/state';
        $lock = $instance.'/export-lock';
        $this->writePrivate($lock, '');
        $this->writePrivate($state.'/session-lock-identity', $this->identity($lock));
        $this->writePrivate($state.'/session-admission', 'open');
        $this->writePrivate($state.'/session-starts-pending', '0');
        $this->writePrivate($instance.'/flock', '/usr/bin/flock');
        $this->writePrivate($this->generation.'/tools-image', 'sha256:'.str_repeat('f', 64));

        return $lock;
    }

    public function enrollReleaseGate(): void
    {
        $this->enrollExportLock();
        $state = $this->instance().'/state';
        $this->writePrivate($state.'/release-boundary', 'first:enrolled-engine');
        $this->writePrivate($state.'/runtime-admission', 'open');
    }

    private function identity(string $path): string
    {
        $identity = stat($path);

        if ($identity === false) {
            throw new RuntimeException($path);
        }

        return $identity['dev'].':'.$identity['ino'];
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
        $mocks = [
            'engine', 'loginctl', 'systemctl', 'launchctl', 'supervisor-git',
            'lib/init-system.sh', 'lib/merge-compose.php', 'lib/switch-credential-references.php',
        ];

        foreach ($mocks as $name) {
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
            $this->generation.'/tools',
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
        $this->setMockFile('php-executable', PHP_BINARY);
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
