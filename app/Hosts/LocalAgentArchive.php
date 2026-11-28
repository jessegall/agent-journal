<?php

declare(strict_types=1);

namespace App\Hosts;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Process\Factory;

/**
 * The agent image the local build archived for this machine (images/agent-<os>-<arch>.tar), read and recorded through
 * the image scripts the build uses (scripts/lib/images.sh), so the record and the archive name an image the same way.
 */
final readonly class LocalAgentArchive
{
    private const string LIBRARY = '. scripts/lib/images.sh && ';

    public function __construct(private Factory $processes) {}

    /**
     * Whether the archive is there and holds exactly this image, by its config digest.
     */
    public function holds(string $imageReference): bool
    {
        $read = $this->script('[ -f "$1" ] && read_archive_digest "$1"', [$this->archive()]);

        return $read->successful() && trim($read->output()) === $imageReference;
    }

    /**
     * Records the archived image as the agent image of this machine's architecture.
     */
    public function record(): bool
    {
        return $this->script('record_archive "$1" agent "$2"', [$this->archive(), $this->architecture()])->successful();
    }

    /**
     * @param  list<string>  $arguments
     */
    private function script(string $line, array $arguments): ProcessResult
    {
        $command = [
            'sh',
            '-c',
            self::LIBRARY.$line,
            'sh',
            ...$arguments,
        ];

        return $this->processes->newPendingProcess()->path(base_path())->run($command);
    }

    private function archive(): string
    {
        return 'images/agent-'.str_replace('/', '-', $this->architecture()).'.tar';
    }

    private function architecture(): string
    {
        if (in_array(php_uname('m'), ['arm64', 'aarch64'], true)) {
            return 'linux/arm64';
        }

        return 'linux/amd64';
    }
}
