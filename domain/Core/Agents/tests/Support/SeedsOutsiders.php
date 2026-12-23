<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Dto\ActorOrigin;
use App\Engine\Actors\Models;
use Override;
use Tests\Engine\Fixtures\KnownOrigins;
use Tests\Engine\Fixtures\OutsidersDomain;

/**
 * Makes actors that are no user and no agent here, with a domain that knows where they come from.
 */
trait SeedsOutsiders
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [OutsidersDomain::class];
    }

    /**
     * Someone of another journal, a person unless told otherwise.
     */
    private function outsider(
        string $name = 'Bolt',
        bool $isAgent = false,
        string $journalName = 'Journal of Ada',
    ): Actor {
        $actor = $this->unknownActor($name);

        KnownOrigins::$origins[$actor->actorId()] = new ActorOrigin($journalName, $isAgent);

        return $actor;
    }

    /**
     * An actor nothing here knows, as one whose domain was switched off.
     */
    private function unknownActor(string $name): Actor
    {
        $actor = new Models\Actor();

        $actor->name = $name;

        $actor->save();

        return $actor;
    }
}
