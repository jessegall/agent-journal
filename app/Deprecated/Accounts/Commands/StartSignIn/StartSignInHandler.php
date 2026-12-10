<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\StartSignIn;

use App\Deprecated\Accounts\Commands\OpenSignInAttempt\OpenSignInAttemptCommand;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Support\Data\RecordIdentity;
use Generator;
use App\Deprecated\Accounts\Commands\StartSignIn\StartSignInCommand;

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
