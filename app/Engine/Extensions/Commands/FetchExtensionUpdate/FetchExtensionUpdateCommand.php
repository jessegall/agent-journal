<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\FetchExtensionUpdate;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Extensions\Models\Extension;

/**
 * Has the newest version of an installed extension fetched and looked at, as an install does.
 *
 * @extends Command<null>
 */
#[PageCommand(PageAccess::Owners)]
final readonly class FetchExtensionUpdateCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $extensionId
     * @param  string  $asked  the id the page gives this look, by which it knows the answer to it
     */
    public function __construct(
        #[Target(Extension::class)]
        public string $extensionId,
        public string $asked,
    ) {}
}
