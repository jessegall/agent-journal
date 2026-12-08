<?php

declare(strict_types=1);

namespace App\Accounts\Commands\WatchSignIn;

use App\Accounts\AccountCommand;
use App\Accounts\Routines\SignInObservation;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;

/**
 * The queue worker looks at a sign-in once; the answer is whether it still needs watching.
 *
 * @extends AccountCommand<bool>
 */
#[HandledBy(WatchSignInHandler::class)]
#[CommandEntryAttribute(CommandEntry::DriverWorker, 'sign-in watch')]
final readonly class WatchSignInCommand extends AccountCommand
{
    public function __construct(
        public string $attemptId,
        public string|null $containerId = null,
        public SignInObservation|null $observation = null,
    ) {}
}
