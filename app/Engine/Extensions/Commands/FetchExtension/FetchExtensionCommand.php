<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\FetchExtension;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Extensions\Data\FetchExtensionData;

/**
 * Has an extension fetched from a link and looked at.
 *
 * @extends Command<null>
 */
#[PageCommand(PageAccess::Owners)]
final readonly class FetchExtensionCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public FetchExtensionData $data) {}
}
