<?php

declare(strict_types=1);

namespace App\Http\ProjectChoices;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\LocalProjectStartData;
use App\Http\Data\ProjectChoiceData;
use App\Http\Data\ProjectPlaceData;
use App\Http\Pages\Contracts\ProjectChoiceSource;
use App\Http\Pages\Contracts\ProjectChoiceSourceProvider;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Session\Session;

/**
 * Reads the projects an actor can choose from the enabled domains that offer them; none while no domain does.
 */
final readonly class ProjectChoiceReader
{
    public function __construct(private DomainRegistry $domains, private Container $container) {}

    /**
     * The projects the actor can choose, from every domain that offers them.
     *
     * @param  Actor  $actor
     * @return list<ProjectChoiceData>
     */
    public function choicesFor(Actor $actor): array
    {
        $choices = [];

        foreach ($this->domains->providing(ProjectChoiceSourceProvider::class) as $domain) {
            /**
             * @var ProjectChoiceSource $source
             */
            $source = $this->container->make($domain->projectChoiceSource());

            $choices = [
                ...$choices,
                ...$source->choicesFor($actor),
            ];
        }

        return $choices;
    }

    /**
     * The items that start a chat for a folder on the user's machine, one from each domain that offers projects.
     *
     * @param  Session  $session
     * @return list<LocalProjectStartData>
     */
    public function localStarts(Session $session): array
    {
        $starts = [];

        foreach ($this->domains->providing(ProjectChoiceSourceProvider::class) as $domain) {
            /**
             * @var ProjectChoiceSource $source
             */
            $source = $this->container->make($domain->projectChoiceSource());

            $starts[] = $source->localStart($session);
        }

        return $starts;
    }

    /**
     * The event groups that change the choices of any domain that offers projects.
     *
     * @return list<class-string>
     */
    public function invalidatedBy(): array
    {
        $groups = [];

        foreach ($this->domains->providing(ProjectChoiceSourceProvider::class) as $domain) {
            /**
             * @var ProjectChoiceSource $source
             */
            $source = $this->container->make($domain->projectChoiceSource());

            array_push($groups, ...$source->invalidatedBy());
        }

        return array_values(array_unique($groups));
    }

    /**
     * Whether any domain that offers projects lets the actor choose the project.
     */
    public function offers(Actor $actor, string $projectId): bool
    {
        foreach ($this->domains->providing(ProjectChoiceSourceProvider::class) as $domain) {
            /**
             * @var ProjectChoiceSource $source
             */
            $source = $this->container->make($domain->projectChoiceSource());

            if ($source->offers($actor, $projectId)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The project the agent of the actor works in now, from the first domain that knows one; none while it works in none.
     *
     * @param  string  $actorId
     * @return Option<ProjectPlaceData>
     */
    public function placeOf(string $actorId): Option
    {
        foreach ($this->domains->providing(ProjectChoiceSourceProvider::class) as $domain) {
            /**
             * @var ProjectChoiceSource $source
             */
            $source = $this->container->make($domain->projectChoiceSource());
            $place = $source->placeOf($actorId);

            if ($place->isDefined()) {
                return $place;
            }
        }

        return None::create();
    }
}
