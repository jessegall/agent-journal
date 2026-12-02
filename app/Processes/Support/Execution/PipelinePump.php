<?php

declare(strict_types=1);

namespace App\Processes\Support\Execution;

use App\Processes\Contracts\StopSignal;
use App\Processes\Enums\OutputStream;
use App\Processes\Execution\SpawnedProcess;

/**
 * Moves bytes between the concurrent commands of a pipeline: each stage's output goes to the recording callback, then
 * to the next command, with at most 1 MiB waiting per stage. When a consumer ends, its producer's pipe closes, so the
 * producer gets SIGPIPE as in a shell.
 */
final class PipelinePump
{
    private const int WAITING_BYTES = 1_048_576;

    /**
     * @param  list<SpawnedProcess>  $commands
     * @param  callable(int, OutputStream, string): void  $onOutput  command index, stream, bytes
     */
    public function run(array $commands, callable $onOutput, StopSignal $stop): void
    {
        pcntl_signal(SIGPIPE, SIG_IGN);
        $last = count($commands) - 1;
        $readers = [];
        $inputs = [];

        foreach ($commands as $index => $command) {
            foreach ($command->openPipes() as $descriptor => $pipe) {
                stream_set_blocking($pipe, false);

                if ($descriptor === 0) {
                    $inputs[$index] = $pipe;

                    continue;
                }

                $readers["{$index}:{$descriptor}"] = $pipe;
            }
        }

        $waiting = array_fill(0, count($commands), '');

        while ($readers !== [] && ! $stop->isRequested()) {
            $read = array_values(
                array_filter(
                    $readers,
                    fn ($pipe, string $key) => ! str_ends_with($key, ':1') || strlen(
                        $waiting[(int) $key],
                    ) < self::WAITING_BYTES,
                    ARRAY_FILTER_USE_BOTH,
                ),
            );

            $write = array_values(
                array_filter($inputs, fn ($pipe, int $index) => $waiting[$index - 1] !== '', ARRAY_FILTER_USE_BOTH),
            );

            $except = null;

            if (($read !== [] || $write !== []) && @stream_select($read, $write, $except, 0, 200_000) === false) {
                break;
            }

            // Only the descriptors select found ready are read, so a stage whose next command lags is left alone
            // until its waiting bytes fall under the bound.
            $ready = array_filter($readers, fn ($pipe) => in_array($pipe, $read, true));

            foreach ($ready as $key => $pipe) {
                [$index, $descriptor] = array_map(intval(...), explode(':', $key));
                $bytes = fread($pipe, 65_536);

                if ($bytes !== false && $bytes !== '') {
                    $onOutput($index, $descriptor === 1 ? OutputStream::Stdout : OutputStream::Stderr, $bytes);
                    $waiting[$index] .= $descriptor === 1 && $index < $last && isset($inputs[$index + 1]) ? $bytes : '';
                }

                if (feof($pipe)) {
                    fclose($pipe);
                    unset($readers[$key]);
                }
            }

            foreach ($inputs as $index => $input) {
                $consumerEnded = $commands[$index]->hasEnded();

                if ($waiting[$index - 1] !== '' && ! $consumerEnded) {
                    // A full pipe takes nothing and keeps every byte for the next round; a pipe the next command
                    // closed fails, which ends the stage as its end would.
                    $written = @fwrite($input, $waiting[$index - 1]);
                    $consumerEnded = $written === false;

                    if (! $consumerEnded) {
                        $waiting[$index - 1] = substr($waiting[$index - 1], $written);
                    }
                }

                $producerDone = ! isset($readers[($index - 1).':1']);

                if ($consumerEnded || ($producerDone && $waiting[$index - 1] === '')) {
                    fclose($input);
                    unset($inputs[$index]);
                    $waiting[$index - 1] = '';

                    $producer = $readers[($index - 1).':1'] ?? null;

                    if ($consumerEnded && $producer !== null) {
                        fclose($producer);
                        unset($readers[($index - 1).':1']);
                    }
                }
            }
        }
    }
}
