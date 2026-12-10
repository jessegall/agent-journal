<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Installation;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Deprecated\Support\Installation\MockHostSupervisor;

final readonly class MockHostEnrollment
{
    public string $request;

    public string $installation;

    public string $registry;

    private string $policy;

    public function __construct(private MockHostSupervisor $host)
    {
        $this->request = $host->home.'/enrollment';
        $this->installation = $host->home.'/journal';
        $this->registry = $host->home.'/registry';
        $policy = $host->home.'/reviewed-policy';
        $this->policy = $policy;
        $configuration = $host->home.'/engine-config';

        foreach ([$this->request, $this->installation, $this->registry, $policy, $configuration] as $folder) {
            File::makeDirectory($folder, 0700);
        }

        foreach (File::allFiles($host->generation) as $file) {
            $destination = $policy.'/'.$file->getRelativePathname();
            File::ensureDirectoryExists(dirname($destination), 0700);
            File::copy($file->getPathname(), $destination);
            chmod($destination, 0600);
        }

        $mockFolder = dirname($host->generation, 2).'/docker-config/mock-folder';
        $this->write($configuration.'/mock-folder', trim(File::get($mockFolder)));
        $this->prepareRequest($policy, $configuration);
        $this->preparePolicy($policy);
    }

    public function endpoint(string $endpoint): void
    {
        $this->write($this->request.'/endpoint', $endpoint);
    }

    public function enroll(): Process
    {
        return $this->runInstaller('enroll');
    }

    public function install(): Process
    {
        return $this->runInstaller('install');
    }

    public function useSystemd(): void
    {
        $this->write($this->request.'/manager', 'systemd');
        $this->write($this->request.'/init-system', $this->host->home.'/bin/systemctl');
    }

    public function reviewRuntime(): void
    {
        foreach (['app' => 'app', 'share' => 'domain/Sharing', 'web' => 'resources'] as $service => $input) {
            $build = $this->policy.'/builds/'.$service;
            File::makeDirectory($build, 0700, true);
            $recipe = 'FROM scratch';
            $this->write($build.'/Dockerfile', $recipe);
            $this->write($build.'/inputs', $input);
        }

        $this->write($this->policy.'/git', $this->host->home.'/bin/supervisor-git');
        $this->write($this->policy.'/flock', '/usr/bin/flock');
    }

    /** @param list<string> $services */
    public function runtimeServices(array $services): void
    {
        $config = json_encode(['services' => array_fill_keys($services, [])], JSON_THROW_ON_ERROR);
        $this->write($this->policy.'/runtime.yaml', $config);
        $this->write($this->policy.'/runtime-config', $config);
        $this->host->setMockFile('runtime-config', $config);
        $this->host->setMockFile('runtime-services', implode("\n", $services));
    }

    public function publishStatusIn(string $folder): void
    {
        $this->write($this->policy.'/status-folder', $folder);
    }

    public function bootstrap(string $script): Process
    {
        return new Process(['sh', base_path($script)], $this->host->home, $this->bootstrapEnvironment());
    }

    public function freshInstall(string $password): Process
    {
        $command = ['sh', '-c', 'exec 3<&0; exec sh "$1"', 'install', base_path('install.sh')];
        $environment = [...$this->bootstrapEnvironment(), 'JOURNAL_OWNER_PASSWORD_FD' => '3', 'TERM' => 'dumb'];
        $process = new Process($command, $this->host->home, $environment);
        $process->setInput($password."\n");

        return $process;
    }

    /** @return array<string, string> */
    private function bootstrapEnvironment(): array
    {
        return [
            ...$this->host->dockerEnvironment(),
            'HOME' => $this->host->home,
            'JOURNAL_HOST_REQUEST' => $this->request,
            'JOURNAL_HOST_INSTALLER' => base_path('scripts/supervisor/install-host.sh'),
        ];
    }

    private function runInstaller(string $mode): Process
    {
        $command = ['sh', base_path('scripts/supervisor/install-host.sh'), $mode, $this->request];
        $configuration = $this->host->home.'/engine-config/mock-folder';
        $environment = ['HOME' => $this->host->home, 'STAND_IN' => trim(File::get($configuration))];
        $process = new Process($command, $this->host->home, $environment);
        $process->run();

        return $process;
    }

    public function instance(string $reservation): string
    {
        return trim(File::get($reservation.'/instance'));
    }

    public function recovery(string $reservation): string
    {
        return $this->host->home.'/.local/share/agent-journal-recovery/'.basename($this->instance($reservation));
    }

    public function existingInstallation(string $key): void
    {
        $this->write($this->installation.'/.installed-commit', str_repeat('a', 40));
        $this->write($this->installation.'/.credentials.env', 'INTEGRATION_CREDENTIALS_KEY='.$key);
    }

    public function reviewAccountsVolume(string $volume, string $applicationKey): void
    {
        $this->write($this->policy.'/accounts-volume', $volume);
        $this->write($this->installation.'/.env', 'APP_KEY=base64:'.$applicationKey);
    }

    private function prepareRequest(string $policy, string $configuration): void
    {
        $request = [
            'home' => $this->host->home,
            'registry' => $this->registry,
            'installation' => $this->installation,
            'policy' => $policy,
            'docker' => $this->host->home.'/bin/engine',
            'endpoint' => 'unix:///run/mock/docker.sock',
            'docker-config' => $configuration,
            'project' => 'orchard',
            'generation' => 'first',
            'manager' => 'foreground',
            'linger' => 'no',
        ];

        foreach ($request as $name => $setting) {
            $this->write($this->request.'/'.$name, $setting);
        }
    }

    private function preparePolicy(string $policy): void
    {
        $services = ['postgres', 'redis', 'agent-docker'];
        $config = json_encode(['services' => array_fill_keys($services, [])], JSON_THROW_ON_ERROR);
        $files = [
            'reviewed' => 'first',
            'runtime.yaml' => $config,
            'runtime-config' => $config,
            'runtime.env' => 'JOURNAL_OWNER_EMAIL=owner@journal.local',
            'volumes' => 'orchard-database',
            'networks' => 'orchard-agents',
            'credential-image' => 'sha256:'.str_repeat('d', 64),
            'credential-volume' => 'orchard-credentials',
            'tools-image' => 'sha256:'.str_repeat('e', 64),
            'repository' => 'https://journal.example/releases.git',
            'branch' => 'version-6',
        ];

        foreach ($files as $name => $setting) {
            $this->write($policy.'/'.$name, $setting);
        }

        $this->host->setMockFile('runtime-config', $config);
        $this->host->setMockFile('runtime-services', implode("\n", $services));
    }

    private function write(string $path, string $contents): void
    {
        File::put($path, $contents."\n");
        chmod($path, 0600);
    }
}
