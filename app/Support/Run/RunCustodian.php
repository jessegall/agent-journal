<?php

declare(strict_types=1);

namespace App\Support\Run;

use App\Support\Run\Exceptions\CustodianRefused;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The host's run custodian (programs/runner/runworker), reached on the socket its session names: it owns a submitted
 * run from its start to its end, so the run goes on when the tool call that waited on it returns.
 */
final readonly class RunCustodian
{
    public function __construct(private string $socket) {}

    /**
     * Hands the run to the custodian once; a run it already owns is never started again.
     *
     * @param  list<string>  $command
     *
     * @throws CustodianRefused when the custodian cannot take the run
     */
    public function submit(string $runId, array $command): void
    {
        $environment = array_filter(
            getenv(),
            fn (string $name) => $name !== ForegroundAttachment::CUSTODIAN_VARIABLE,
            ARRAY_FILTER_USE_KEY,
        );

        $this->ask([
            'operation' => 'submit',
            'run_id' => $runId,
            'command' => $command,
            'folder' => (string) getcwd(),
            'environment' => array_map(
                fn (string $name, string $value) => "{$name}={$value}",
                array_keys($environment),
                $environment,
            ),
        ], timeout: 10);
    }

    public function awaitEnd(string $runId): CustodianEnd
    {
        return $this->awaitEndWithin($runId, PHP_INT_MAX)->get();
    }

    /**
     * The run's end if it comes within the seconds; none when they run out first.
     *
     * @return Option<CustodianEnd>
     */
    public function awaitEndWithin(string $runId, int $seconds): Option
    {
        $reply = $this->ask(['operation' => 'attach', 'run_id' => $runId], timeout: $seconds);

        if ($reply->exit === null) {
            return None::create();
        }

        return Some::create(new CustodianEnd($reply->output, $reply->exit));
    }

    /**
     * @param  array<string, mixed>  $request
     * @return CustodianReply the reply, without an exit when none came in time
     *
     * @throws CustodianRefused
     */
    private function ask(array $request, int $timeout): CustodianReply
    {
        $connection = @stream_socket_client("unix://{$this->socket}", $code, $message, 10);

        if ($connection === false) {
            throw CustodianRefused::unreachable($message);
        }

        stream_set_timeout($connection, min($timeout, 86400));
        fwrite($connection, json_encode($request, JSON_THROW_ON_ERROR)."\n");
        $line = fgets($connection);
        fclose($connection);

        if ($line === false) {
            return new CustodianReply();
        }

        $reply = CustodianReply::from(json_decode($line, true, 8, JSON_THROW_ON_ERROR));

        if ($reply->refusal !== '') {
            throw CustodianRefused::because($reply->refusal);
        }

        return $reply;
    }
}
