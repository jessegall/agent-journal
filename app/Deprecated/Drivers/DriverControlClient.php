<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers;

use App\Agents\Exceptions\StartRefused;
use App\Deprecated\Drivers\Data\KeptHandOver;
use App\Deprecated\Drivers\Data\KeptHandOverReply;
use App\Deprecated\Drivers\Data\KeptSubmission;
use App\Deprecated\Drivers\Exceptions\LineSocketLost;
use App\Deprecated\Drivers\Exceptions\LineTooLong;
use App\Deprecated\Drivers\Support\LineSocket;
use Illuminate\Container\Attributes\Config;
use App\Deprecated\Drivers\KeptDriverOwner;

/**
 * The dispatcher's side of the driver owner's control socket: it hands a reserved turn of a kept driver to the owner
 * and gives back where the turn runs.
 *
 * @deprecated
 */
final readonly class DriverControlClient
{
    /**
     * The seconds the owner is given to reply, a new generation's image build and start included.
     */
    private const int REPLY_WAIT_SECONDS = 600;

    /**
     * The seconds the owner's socket is waited for.
     */
    private const int CONNECT_WAIT_SECONDS = 5;

    public function __construct(
        #[Config('journal.accounts.driver_stdio_root')]
        private string $driverStdio,
    ) {}

    /**
     * Hands the session's reserved turn to its kept driver.
     *
     * @throws StartRefused when the owner cannot be reached or refuses the turn
     */
    public function submit(string $sessionId, string $turnId): KeptSubmission
    {
        $handOver = new KeptHandOver($sessionId, $turnId);
        $reply = $this->exchange($handOver);

        return $reply->submission();
    }

    /**
     * @throws StartRefused
     */
    private function exchange(KeptHandOver $handOver): KeptHandOverReply
    {
        $socket = KeptDriverOwner::controlSocketIn($this->driverStdio);

        try {
            $connection = LineSocket::connect($socket, self::CONNECT_WAIT_SECONDS);
            $connection->writeLine($handOver->toJson());
            $line = $connection->readLine(self::REPLY_WAIT_SECONDS);
            $connection->close();
        } catch (LineSocketLost|LineTooLong $lost) {
            throw StartRefused::keptDriverLost($lost);
        }

        return KeptHandOverReply::from(json_decode($line, true, flags: JSON_THROW_ON_ERROR));
    }
}
