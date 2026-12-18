<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\MatchRemover;
use App\Engine\Updates\UpdateFolder;
use App\Http\Data\LogLineData;
use App\Http\Data\ServiceLogData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\ServiceLogRequest;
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

    /**
     * A terminal colour code a service may print, such as the colour of a log level.
     */
    private const string COLOUR_CODE = '/\e\[[0-9;]*[A-Za-z]/';

    public function __construct(
        private ServiceLogRequest $request,
        private UpdateFolder $folder,
        private DockerService $docker,
    ) {}

    /**
     * The container's last lines, oldest first, with a note when older ones were left out.
     */
    #[Override]
    public function resolve(): ServiceLogData
    {
        $container = $this->request->container();
        $lines = $this->logOf($container)->map(self::printedLinesOf(...))->getOrElse([]);
        $cutNote = __('core.pages.settings.services.cut_note', ['count' => self::LINE_LIMIT]);
        $isCut = count($lines) >= self::LINE_LIMIT;

        return ServiceLogData::from([
            'container' => $container,
            'lines' => array_map(self::lineOf(...), $lines),
            'cutNote' => $isCut ? $cutNote : null,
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

        if ($inspection?->hasLabel(ContainerStart::PROBE_LABEL, 'yes') === true) {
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
     * One line, split into the time Docker put before it and its text, without the colour codes a service printed.
     */
    private static function lineOf(string $printed): LogLineData
    {
        $line = MatchRemover::remove(self::COLOUR_CODE, $printed);
        $fields = explode(' ', $line, 2);
        $hasTime = count($fields) === 2 && preg_match('/^\d{4}-\d{2}-\d{2}T/', $fields[0]) === 1;

        return LogLineData::from(['time' => $hasTime ? $fields[0] : null, 'text' => $hasTime ? $fields[1] : $line]);
    }
}
