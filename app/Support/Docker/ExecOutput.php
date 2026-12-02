<?php

declare(strict_types=1);

namespace App\Support\Docker;

use App\Support\Docker\Exceptions\ExecStreamFailed;

/**
 * The raw output of an exec started with its output attached: each read waits at most a second and answers no bytes
 * while the command is silent, and the output has ended once Docker closes the connection.
 */
final readonly class ExecOutput
{
    /**
     * @param  resource  $connection  the socket Docker handed over to the exec's output
     */
    public function __construct(private mixed $connection, private string $execId) {}

    /**
     * @throws ExecStreamFailed
     */
    public function read(int $byteLimit): string
    {
        $bytes = fread($this->connection, max(1, $byteLimit));

        if ($bytes !== false) {
            return $bytes;
        }

        if (! stream_get_meta_data($this->connection)['timed_out']) {
            throw ExecStreamFailed::lost($this->execId);
        }

        return '';
    }

    public function hasEnded(): bool
    {
        return feof($this->connection);
    }
}
