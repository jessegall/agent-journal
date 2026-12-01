<?php

declare(strict_types=1);

namespace App\Accounts\Commands\WatchSignIn;

use App\Attributes\Commands\Entry;
use App\Bus\Enums\CommandEntry;
use App\Support\Command;

/**
 * The queue worker looks at a sign-in once; the answer is whether it still needs watching.
 *
 * @extends Command<bool>
 */
#[Entry(CommandEntry::DriverWorker)]
final readonly class WatchSignInCommand extends Command
{
    public function __construct(public string $attemptId) {}
}
