<?php

declare(strict_types=1);

namespace App\Processes\Execution;

use App\Pipes\Supervision\SpawnPart;
use App\Processes\Enums\OutputStream;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The folders of a session's own container, which a supervisor that runs for it reads through the container's
 * executor: its machine's folders are not the container's.
 */
final readonly class ContainerFolders
{
    /**
     * Whether this supervisor runs a session's line in that session's container.
     */
    public function isContained(): bool
    {
        return getenv(SpawnPart::EXECUTOR_VARIABLE) !== false && getenv(SpawnPart::RELAY_VARIABLE) !== false;
    }

    /**
     * The real folder the path names in the container, from the working folder, when it is a folder there.
     *
     * @return Option<string>
     */
    public function folderOf(string $path, string $workingFolder): Option
    {
        [$resolved, $isResolved] = $this->run(['realpath', '-e', '--', $path], $workingFolder);
        $folder = rtrim($resolved, "\n");

        if (! $isResolved || $folder === '' || ! $this->run(['test', '-d', $folder], $workingFolder)[1]) {
            return None::create();
        }

        return Some::create($folder);
    }

    /**
     * The command's standard output in the container and whether it ended with status 0.
     *
     * @param  list<string>  $argv
     * @return array{0: string, 1: bool}
     */
    private function run(array $argv, string $workingFolder): array
    {
        $process = SpawnedProcess::start([
            (string) getenv(SpawnPart::RELAY_VARIABLE),
            'exec-part',
            '--socket',
            (string) getenv(SpawnPart::EXECUTOR_VARIABLE),
            '--cwd',
            $workingFolder,
            '--',
            ...$argv,
        ], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], '/', []);

        if (is_string($process)) {
            return [
                '',
                false,
            ];
        }

        $output = '';

        $process->drain(function (OutputStream $stream, string $bytes) use (&$output): void {
            $output .= $stream === OutputStream::Stdout ? $bytes : '';
        });

        $end = $process->wait();

        return [
            $output,
            $end->hasStatus() && $end->code === 0,
        ];
    }
}
