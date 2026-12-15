<?php

declare(strict_types=1);

namespace App\Http\ProjectChoices;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\DomainRegistry;
use App\Http\Data\CreationOptionData;
use App\Http\Pages\Contracts\ProjectChoiceSource;
use App\Http\Pages\Contracts\ProjectChoiceSourceProvider;
use Illuminate\Contracts\Container\Container;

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
     * @return list<CreationOptionData>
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
     * The projects the actor sees but cannot choose, from every domain that offers projects.
     *
     * @param  Actor  $actor
     * @return list<CreationOptionData>
     */
    public function unusableFor(Actor $actor): array
    {
        $unusable = [];

        foreach ($this->domains->providing(ProjectChoiceSourceProvider::class) as $domain) {
            /**
             * @var ProjectChoiceSource $source
             */
            $source = $this->container->make($domain->projectChoiceSource());

            $unusable = [
                ...$unusable,
                ...$source->unusableFor($actor),
            ];
        }

        return $unusable;
    }

    /**
     * The options that connect a project, one from each domain that offers projects.
     *
     * @return list<CreationOptionData>
     */
    public function connectOptions(): array
    {
        $options = [];

        foreach ($this->domains->providing(ProjectChoiceSourceProvider::class) as $domain) {
            /**
             * @var ProjectChoiceSource $source
             */
            $source = $this->container->make($domain->projectChoiceSource());

            $options[] = $source->connectOption();
        }

        return $options;
    }

    /**
     * The ids of the projects whose own folder an agent writes in now, from every domain that offers projects.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    public function busyFor(Actor $actor): array
    {
        $busy = [];

        foreach ($this->domains->providing(ProjectChoiceSourceProvider::class) as $domain) {
            /**
             * @var ProjectChoiceSource $source
             */
            $source = $this->container->make($domain->projectChoiceSource());

            $busy = [
                ...$busy,
                ...$source->busyFor($actor),
            ];
        }

        return $busy;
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
}
