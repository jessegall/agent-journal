<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Access\Values\BridgeReservation;
use App\Agents\Drivers\Hooks\DriverReply;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * The endpoint's answer to the host: what the driver's hook prints, on which stream, and its exit code.
 */
final class HookResponse extends Data
{
    /**
     * @param  Optional|BridgeReservation  $reservation  what the shell bridge may run for an admitted shell call
     */
    public function __construct(
        public readonly string $stdout,
        public readonly string $stderr,
        public readonly int $exitCode,
        public readonly Optional|BridgeReservation $reservation,
    ) {}

    public static function fromDriverReply(DriverReply $reply): self
    {
        $reservation = $reply->reservation->getOrCall(fn () => Optional::create());

        return new self($reply->stdout, $reply->stderr, $reply->exitCode, $reservation);
    }
}
