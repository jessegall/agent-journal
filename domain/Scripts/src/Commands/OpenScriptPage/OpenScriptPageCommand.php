<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\OpenScriptPage;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Scripts\Data\OpenScriptPageData;

/**
 * Moves the page the user has open to the address a script's REDIRECT chose; nothing happens while no page is open.
 *
 * @extends Command<null>
 */
final readonly class OpenScriptPageCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public OpenScriptPageData $data) {}
}
