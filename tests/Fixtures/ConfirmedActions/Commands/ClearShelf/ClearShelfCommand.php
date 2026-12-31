<?php

declare(strict_types=1);

namespace Tests\Fixtures\ConfirmedActions\Commands\ClearShelf;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\PasswordRequired;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;

/**
 * Clears a shelf.
 *
 * @extends Command<null>
 */
#[PageCommand(PageAccess::Owners)]
#[PasswordRequired('core.frontend.words.cancel')]
final readonly class ClearShelfCommand extends Command
{
    public function __construct(public string $shelf) {}
}
