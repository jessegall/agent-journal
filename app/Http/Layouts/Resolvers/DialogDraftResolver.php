<?php

declare(strict_types=1);

namespace App\Http\Layouts\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\DomainRegistry;
use App\Http\Data\DialogDraftData;
use App\Http\Pages\Contracts\DialogDraftProvider;
use App\Http\Pages\Contracts\PageResolver;
use Illuminate\Contracts\Container\Container;

/**
 * The signed-in actor's newest draft of a creation dialog, read from the domain that drafts them; none while no domain
 * does.
 *
 * @implements PageResolver<DialogDraftData|null>
 */
final readonly class DialogDraftResolver implements PageResolver
{
    public function __construct(
        private DomainRegistry $domains,
        private Container $container,
        private CurrentActor $current,
    ) {}

    /**
     * The newest draft, or none.
     */
    public function resolve(): DialogDraftData|null
    {
        foreach ($this->domains->domains() as $domain) {
            if ($domain instanceof DialogDraftProvider) {
                $reader = $this->container->make($domain->dialogDraftReader());

                return $reader->newestOf($this->current->actor())->getOrElse(null);
            }
        }

        return null;
    }
}
