<?php

declare(strict_types=1);

namespace App\Records\Commands\RemoveLinks;

use App\Bus\Contracts\CommandHandler;
use App\Records\Models\Link;
use App\Resolvers\Records\LinkResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use Illuminate\Support\Collection;

/**
 * Removes each link that is still there.
 */
final readonly class RemoveLinksHandler implements CommandHandler
{
    /**
     * @param  LinkResolver<Collection<int, Link>>  $links
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Bind, Lock]
        private LinkResolver $links,

    ) {}

    public function handle(RemoveLinksCommand $command): void
    {
        foreach ($this->links->resolve() as $link) {
            $link->remove();
        }
    }
}
