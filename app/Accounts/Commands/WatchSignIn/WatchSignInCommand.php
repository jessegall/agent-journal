<?php

declare(strict_types=1);

namespace App\Accounts\Commands\WatchSignIn;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * The queue worker looks at a sign-in once; the answer is whether it still needs watching.
 *
 * @extends Command<bool>
 */
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class WatchSignInCommand extends Command
{
    public function __construct(public string $attemptId, public string|null $containerId = null) {}
}
