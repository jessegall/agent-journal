<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerInspection;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Http\Data\ServiceLogData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\SettingServiceLogRequest;
use Illuminate\Http\Client\ConnectionException;
use Override;

/**
 * The last lines of the log of the container a reload names: one of the journal's own, as the updater wrote it, or one
 * of the agent daemon's, read from the daemon.
 *
 * @implements PageResolver<ServiceLogData>
 */
final readonly class ServiceLogResolver implements PageResolver
{
    /**
     * The most lines a log shows.
     */
    private const int LINE_LIMIT = 1000;

    public function __construct(
        private SettingServiceLogRequest $request,
        private UpdateFolder $folder,
        private DockerService $docker,
    ) {}

    /**
     * The container's last lines, oldest first, with a note when older ones were left out or the log could not be read.
     */
    #[Override]
    public function resolve(): ServiceLogData
    {
        $container = $this->request->container();

        try {
            $log = $this->logOf($container);
        } catch (ConnectionException) {
            return ServiceLogData::from([
                'container' => $container,
                'lines' => [],
                'note' => __('core.pages.settings.services.log_failed'),
            ]);
        }

        $lines = $log->map(self::printedLinesOf(...))->getOrElse([]);
        $cutNote = __('core.pages.settings.services.cut_note', ['count' => self::LINE_LIMIT]);
        $isCut = count($lines) >= self::LINE_LIMIT;

        return ServiceLogData::from([
            'container' => $container,
            'lines' => $lines,
            'note' => Option::when($isCut, $cutNote),
        ]);
    }

    /**
     * The container's last lines: from the agent daemon for one of its containers, else as the updater wrote them;
     * none when there is no log.
     *
     * @param  string  $container
     * @return Option<string>
     */
    private function logOf(string $container): Option
    {
        if ($this->request->isAgentContainer()) {
            return $this->agentLogOf($container);
        }

        return $this->folder->logOf($container);
    }

    /**
     * The last lines of one of the agent daemon's containers; none for one that only checks an image, as the build that
     * started it shows what it printed.
     *
     * @param  string  $container
     * @return Option<string>
     */
    private function agentLogOf(string $container): Option
    {
        $inspection = $this->docker->inspectNamed($container);

        if ($inspection->filter(self::isProbe(...))->isDefined()) {
            return None::create();
        }

        return new Some($this->docker->recentLogsOf($container, self::LINE_LIMIT));
    }

    /**
     * The lines of a log that hold anything, in order.
     *
     * @param  string  $text
     * @return list<string>
     */
    private static function printedLinesOf(string $text): array
    {
        return array_values(array_filter(explode("\n", $text)));
    }

    /**
     * Whether the container only probes an agent's image.
     */
    private static function isProbe(ContainerInspection $container): bool
    {
        return $container->hasLabel(ContainerStart::PROBE_LABEL, 'yes');
    }
}
