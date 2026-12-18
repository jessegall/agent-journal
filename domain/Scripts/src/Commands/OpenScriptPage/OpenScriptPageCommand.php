<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\OpenScriptPage;

use App\Engine\Bus\UserAuthenticatedCommand;
use Domain\Scripts\Data\OpenScriptPageData;

/**
 * Moves the page the user has open to the address a script's REDIRECT chose; nothing happens while no page is open.
 *
 * @extends UserAuthenticatedCommand<null>
 */
final readonly class OpenScriptPageCommand extends UserAuthenticatedCommand
{
    public function __construct(public OpenScriptPageData $data) {}
}
