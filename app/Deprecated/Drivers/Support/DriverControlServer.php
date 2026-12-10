<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Support;

use App\Agents\Exceptions\StartRefused;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Docker\Exceptions\MountsRefused;
use App\Deprecated\Drivers\Data\KeptHandOver;
use App\Deprecated\Drivers\Data\KeptHandOverReply;
use App\Deprecated\Drivers\Exceptions\LineSocketLost;
use App\Deprecated\Drivers\Exceptions\LineTooLong;
use App\Deprecated\Drivers\KeptDriverOwner;
use App\Deprecated\Sessions\Exceptions\DriverNotReady;
use App\Deprecated\Drivers\Support\LineSocket;

/**
 * The driver owner's side of its control socket: each connection hands over one turn as a JSON line and gets one JSON
 * line back, where the turn runs or why it could not.
 *
 * @deprecated
 */
final class DriverControlServer
{
    /**
     * The seconds a connected client is given to send its hand-over.
     */
    private const int HAND_OVER_WAIT_SECONDS = 5;

    /**
     * @param  resource  $server
     */
    private function __construct(
        private $server,
        private readonly KeptDriverOwner $owner,
    ) {}

    /**
     * Listens on the socket; the caller removed one an earlier owner left behind.
     */
    public static function listen(string $socket, KeptDriverOwner $owner): self
    {
        $errorCode = 0;
        $errorText = '';
        $server = stream_socket_server("unix://{$socket}", $errorCode, $errorText);

        if ($server === false) {
            throw LineSocketLost::at($socket, "the driver owner cannot listen: {$errorText}");
        }

        return new self($server, $owner);
    }

    /**
     * Serves the one client that connects within the seconds, if any.
     */
    public function serveNext(float $waitSeconds): void
    {
        $connection = @stream_socket_accept($this->server, $waitSeconds);

        if ($connection === false) {
            return;
        }

        $client = LineSocket::of('control client', $connection);

        try {
            $this->serve($client);
        } catch (LineSocketLost|LineTooLong $lost) {
            report($lost);
        }

        $client->close();
    }

    /**
     * Reads the client's hand-over and writes the reply back.
     *
     * @throws LineSocketLost when the client left or sent nothing in time
     * @throws LineTooLong
     */
    private function serve(LineSocket $client): void
    {
        $line = $client->readLine(self::HAND_OVER_WAIT_SECONDS);
        $handOver = KeptHandOver::from(json_decode($line, true, flags: JSON_THROW_ON_ERROR));
        $reply = $this->replyTo($handOver);
        $client->writeLine($reply->toJson());
    }

    private function replyTo(KeptHandOver $handOver): KeptHandOverReply
    {
        try {
            $submission = $this->owner->submit($handOver->sessionId, $handOver->turnId);

            return KeptHandOverReply::taken($submission);
        } catch (LineSocketLost|DriverNotReady|StartRefused|ImageBuildFailed|MountsRefused $refusal) {
            return KeptHandOverReply::refused($refusal->getMessage());
        }
    }
}
