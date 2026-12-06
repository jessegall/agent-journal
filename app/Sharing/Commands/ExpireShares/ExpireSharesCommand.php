<?php

declare(strict_types=1);

namespace App\Sharing\Commands\ExpireShares;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;
use App\Sharing\Support\ShareExpiry;

/**
 * The sharing supervisor expires, oldest first, at most 100 shares and proposals whose deadline has passed, and says
 * whether more are waiting.
 *
 * @extends Command<ShareExpiry>
 */
#[CommandEntryAttribute(CommandEntry::ShareGateway)]
final readonly class ExpireSharesCommand extends Command {}
