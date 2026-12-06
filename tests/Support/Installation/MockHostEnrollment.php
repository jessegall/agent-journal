<?php

declare(strict_types=1);

namespace Tests\Support\Installation;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

final readonly class MockHostEnrollment
{
    public string $request;

    public string $installation;

    public string $registry;

    public function __construct(private MockHostSupervisor $host)
    {
        $this->request = $host->home.'/enrollment';
        $this->installation = $host->home.'/journal';
        $this->registry = $host->home.'/registry';
        $policy = $host->home.'/reviewed-policy';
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
        $process = new Process(['sh', base_path('scripts/supervisor/install-host.sh'), 'enroll', $this->request], $this->host->home);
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
            'runtime.env' => '',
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
