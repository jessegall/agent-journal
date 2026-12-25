<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\EndSharedChats;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use Domain\JournalLinks\Commands\JournalLinkCommand;

/**
 * Ends every chat another journal joined here and every open invite, as they only know an address that is gone.
 *
 * @extends JournalLinkCommand<null>
 */
#[Atomic]
#[InternalCommand]
final readonly class EndSharedChatsCommand extends JournalLinkCommand {}
