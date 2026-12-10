<?php

declare(strict_types=1);

namespace App\Accounts\Commands\StartSignIn;

use App\Accounts\Commands\OpenSignInAttempt\OpenSignInAttemptCommand;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Support\Data\RecordIdentity;
use Generator;

/**
 * Starts signing a new account of the driver in by the method, once the driver offers that sign-in.
 *
 * @deprecated
 */
#[Atomic]
final readonly class StartSignInHandler implements CommandHandler
{
    use InteractsWithBus;

    public function __construct(private DriverService $drivers) {}

    /**
     * @return Generator<int, OpenSignInAttemptCommand, mixed, RecordIdentity>
     */
    public function handle(StartSignInCommand $command): Generator
    {
        $this->drivers->signInProtocolOf($command->driver, $command->method);

        return yield from $this->childResult(new OpenSignInAttemptCommand($command->driver, $command->method));
    }
}
