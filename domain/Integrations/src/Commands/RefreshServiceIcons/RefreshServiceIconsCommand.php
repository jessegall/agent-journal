<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RefreshServiceIcons;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;

/**
 * Has the icon of every provider and service looked for again.
 *
 * @extends Command<null>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class RefreshServiceIconsCommand extends Command {}
