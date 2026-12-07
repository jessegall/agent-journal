<?php

declare(strict_types=1);

namespace App\Http\Requests\Services;

use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ContainerSummary;
use App\Http\InstallationFaultReader;
use App\Http\Requests\Services\Data\ServiceLogData;
use App\Http\Requests\Services\Data\ServiceLogInput;
use App\Http\Requests\Services\Enums\ServiceGroup;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

/**
 * A service's last thousand log lines: an engine service's as the updater last wrote them, an agent container's
 * asked of the agent daemon. Only a service the page lists is read.
 */
final readonly class ServiceLogReader
{
    public const int LINE_LIMIT = 1000;

    /**
     * The most bytes of a log the page is sent.
     */
    private const int BYTE_LIMIT = 512 * 1024;

    public function __construct(
        private InstallationFaultReader $faults,
        private DockerApi $docker,
        private FileService $files,
        #[Config('journal.installation.service_logs')]
        private string $serviceLogs,
    ) {}

    public function __invoke(ServiceLogInput $input): ServiceLogData
    {
        return match ($input->group) {
            ServiceGroup::Engine => $this->engineLog($input->name),
            ServiceGroup::Agents => $this->agentLog($input->name),
        };
    }

    private function engineLog(string $name): ServiceLogData
    {
        $log = FilePath::in(RootFolder::Project, "{$this->serviceLogs}/{$name}.log");
        $isListed = $this->faults->read(CarbonImmutable::now())->configures($name);

        if ($this->hasNoReadableLog($isListed, $log)) {
            return $this->noLog();
        }

        $text = $this->files->readAtMost($log, self::BYTE_LIMIT);

        return ServiceLogData::from(['text' => $text, 'lineLimit' => self::LINE_LIMIT]);
    }

    private function agentLog(string $name): ServiceLogData
    {
        try {
            $container = $this->containerNamed($name);
        } catch (ConnectionException|RequestException) {
            return $this->noLog();
        }

        if ($container === null) {
            return $this->noLog();
        }

        $text = $this->docker->recentLogs($container->id, self::LINE_LIMIT);

        return ServiceLogData::from(['text' => $text, 'lineLimit' => self::LINE_LIMIT]);
    }

    private function noLog(): ServiceLogData
    {
        return ServiceLogData::from(['text' => null, 'lineLimit' => self::LINE_LIMIT]);
    }

    private function containerNamed(string $name): ContainerSummary|null
    {
        foreach ($this->docker->listContainers() as $container) {
            if ($this->hasContainerName($container, $name)) {
                return $container;
            }
        }

        return null;
    }

    private function hasContainerName(\App\Docker\Dtos\ContainerSummary $container, string $name): bool
    {
        return $container->name() === $name;
    }

    private function hasNoReadableLog(bool $isListed, \App\Support\Files\Dtos\FilePath $log): bool
    {
        return ! $isListed || ! $this->files->exists($log);
    }
}
