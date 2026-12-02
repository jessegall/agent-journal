<?php

declare(strict_types=1);

namespace App\Docker\Exceptions;

use RuntimeException;

/**
 * An attached exec's stream could not be read as Docker frames it: the daemon refused the start, the stream ended in
 * the middle of a frame, or a frame named a stream an exec without input never has.
 */
final class DockerStreamFailed extends RuntimeException
{
    public static function handshakeRefused(string $execId, string $answer): self
    {
        return new self("The daemon refused to start exec {$execId}: {$answer}.");
    }

    /**
     * The start was sent only in part, so the daemon may hold a half request and never started the exec.
     */
    public static function partlySent(string $execId, int $sent, int $wanted): self
    {
        return new self("Only {$sent} of {$wanted} bytes of exec {$execId}'s start were sent.");
    }

    public static function prematureEnd(string $execId, string $unfinished): self
    {
        $pending = strlen($unfinished);

        return new self("Exec {$execId}'s stream ended with {$pending} bytes of an unfinished frame.");
    }

    public static function invalidFrame(string $execId, int $stream): self
    {
        return new self("Exec {$execId}'s stream holds a frame of stream {$stream}, which an exec without input never has.");
    }
}
