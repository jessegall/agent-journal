<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Services;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dtos\ContainerSummary;
use App\Deprecated\Http\InstallationFaultReader;
use App\Deprecated\Http\Requests\Services\Data\ServiceLogData;
use App\Deprecated\Http\Requests\Services\Data\ServiceLogInput;
use App\Deprecated\Http\Requests\Services\Enums\ServiceGroup;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

/**
 * A service's last thousand log lines: an engine service's as the updater last wrote them, an agent container's
 * asked of the agent daemon. Only a service the page lists is read.
 *
 * @deprecated
 */
final readonly class ServiceLogReader
{
    /**
     * The most bytes of a log the page is sent.
     */
    private const int BYTE_LIMIT = 512 * 1024;

    public function __construct(
        private InstallationFaultReader $faults,
        private DockerService $docker,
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
            return ServiceLogData::ofText();
        }

        $text = $this->files->readAtMost($log, self::BYTE_LIMIT);

        return ServiceLogData::ofText($text);
    }

    private function agentLog(string $name): ServiceLogData
    {
        $noLog = ServiceLogData::ofText();

        try {
            $container = $this->containerNamed($name);
        } catch (ConnectionException|RequestException) {
            return $noLog;
        }

        if ($container === null) {
            return $noLog;
        }

        $text = $this->docker->recentLogsOf($container->id, ServiceLogData::LINE_LIMIT);

        return ServiceLogData::ofText($text);
    }

    private function containerNamed(string $name): ContainerSummary|null
    {
        foreach ($this->docker->containers() as $container) {
            if ($this->hasContainerName($container, $name)) {
                return $container;
            }
        }

        return null;
    }

    private function hasContainerName(ContainerSummary $container, string $name): bool
    {
        return $container->name() === $name;
    }

    private function hasNoReadableLog(bool $isListed, FilePath $log): bool
    {
        return ! $isListed || ! $this->files->exists($log);
    }
}
