<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Commands\RemoveLinks;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Records\Models\Link;
use App\Deprecated\Resolvers\Records\LinkResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Illuminate\Support\Collection;
use App\Deprecated\Records\Commands\RemoveLinks\RemoveLinksCommand;

/**
 * Removes each link that is still there.
 *
 * @deprecated
 */
final readonly class RemoveLinksHandler implements CommandHandler
{
    /**
     * @param  LinkResolver<Collection<int, Link>>  $links
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock]
        private LinkResolver $links,

    ) {}

    public function handle(RemoveLinksCommand $command): void
    {
        foreach ($this->links->byIds($command->linkIds)->resolve() as $link) {
            $link->remove();
        }
    }
}
