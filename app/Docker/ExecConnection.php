<?php

declare(strict_types=1);

namespace App\Docker;

use App\Docker\Exceptions\DockerStreamFailed;
use App\Docker\Values\ExecFrame;

/**
 * One attached exec on the daemon's socket: its start sent once, the daemon's upgrade awaited apart from it, then its
 * frames read a bounded piece at a time within one second each. It has no input: the exec reads none.
 */
final class ExecConnection
{
    /**
     * The most bytes of the daemon's answer before the stream starts.
     */
    private const int HEADER_BYTE_LIMIT = 8_192;

    /**
     * The most bytes one read takes, so no read holds up the others.
     */
    private const int READ_BYTE_LIMIT = 65_536;

    private const float IO_SECONDS = 1.0;

    /**
     * Bytes of the stream that came with the daemon's answer, given to the decoder before anything read later.
     */
    private string $spillover = '';

    /**
     * @param  resource  $socket
     */
    private function __construct(
        private $socket,
        private readonly string $execId,
        private readonly ExecFrameDecoder $decoder,
    ) {}

    /**
     * Sends the exec's start, once and whole within one second; a start sent in part is never sent again.
     *
     * @throws DockerStreamFailed
     */
    public static function send(string $socketPath, string $execId): self
    {
        $socket = @stream_socket_client("unix://{$socketPath}", $code, $reason, self::IO_SECONDS);

        if ($socket === false) {
            throw DockerStreamFailed::handshakeRefused($execId, $reason);
        }

        stream_set_timeout($socket, (int) self::IO_SECONDS);
        $request = self::startRequest($execId);
        $sent = (int) @fwrite($socket, $request);

        if ($sent !== strlen($request)) {
            fclose($socket);

            throw DockerStreamFailed::partlySent($execId, $sent, strlen($request));
        }

        return new self($socket, $execId, new ExecFrameDecoder($execId));
    }

    /**
     * Waits for the daemon to take the stream over; its answer is read up to the header limit, and any stream bytes
     * that came with it are kept for the first read.
     *
     * @throws DockerStreamFailed
     */
    public function awaitUpgrade(): void
    {
        $answer = '';
        $piece = 'started';

        // Each read waits one second at most; a read that brings nothing ends the wait for an answer.
        while ($piece !== '' && ! str_contains($answer, "\r\n\r\n") && strlen($answer) < self::HEADER_BYTE_LIMIT) {
            $piece = (string) fread($this->socket, self::HEADER_BYTE_LIMIT - strlen($answer));
            $answer .= $piece;
        }

        [$headers, $this->spillover] = array_pad(explode("\r\n\r\n", $answer, 2), 2, '');
        $status = strtok($headers, "\r\n");

        if ($status === false || preg_match('#^HTTP/1\.[01] (101|200) #', $status) !== 1) {
            throw DockerStreamFailed::handshakeRefused($this->execId, $status === false ? 'no answer' : $status);
        }
    }

    /**
     * The frames one bounded read completes, at most one second long; an ended stream with half a frame fails.
     *
     * @return list<ExecFrame>
     *
     * @throws DockerStreamFailed
     */
    public function read(): array
    {
        $bytes = $this->spillover.(string) fread($this->socket, self::READ_BYTE_LIMIT);
        $this->spillover = '';
        $frames = $this->decoder->feed($bytes);

        if ($this->hasEnded()) {
            $this->decoder->finish();
        }

        return $frames;
    }

    public function hasEnded(): bool
    {
        return feof($this->socket);
    }

    public function close(): void
    {
        fclose($this->socket);
    }

    private static function startRequest(string $execId): string
    {
        $body = '{"Detach":false,"Tty":false}';
        $length = strlen($body);

        return "POST /exec/{$execId}/start HTTP/1.1\r\nHost: docker\r\nContent-Type: application/json\r\n"
            ."Connection: Upgrade\r\nUpgrade: tcp\r\nContent-Length: {$length}\r\n\r\n{$body}";
    }
}
