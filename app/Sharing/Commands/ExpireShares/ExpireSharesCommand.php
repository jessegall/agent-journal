<?php

declare(strict_types=1);

namespace App\Sharing\Commands\ExpireShares;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Sharing\SharingCommand;
use App\Sharing\Support\ShareExpiry;

/**
 * The sharing supervisor expires, oldest first, at most 100 shares and proposals whose deadline has passed, and says
 * whether more are waiting.
 *
 * @extends SharingCommand<ShareExpiry>
 */
#[HandledBy(ExpireSharesHandler::class)]
#[CommandEntryAttribute(CommandEntry::ShareGateway, 'sharing supervisor')]
final readonly class ExpireSharesCommand extends SharingCommand {}
