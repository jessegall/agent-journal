<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\ReloadSignalReader;
use Domain\Chat\Contracts\ProjectChoiceSource;
use Domain\Chat\Data\NewChatStartSectionData;
use Domain\Chat\Data\ProjectChoiceData;
use Domain\Chat\Data\ProjectLocationData;
use Domain\Chat\Exceptions\ChatStartRefused;
use Illuminate\Http\Request;

/**
 * Reads the projects an actor can choose from the enabled domains that offer them; none while no domain does.
 */
final readonly class ProjectChoiceReader
{
    public function __construct(
        private Journal $journal,
        private ReloadSignalReader $reloadSignals,
    ) {}

    /**
     * The projects the actor can choose, from every domain that offers them.
     *
     * @param  Actor  $actor
     * @return list<ProjectChoiceData>
     */
    public function choicesFor(Actor $actor): array
    {
        $choices = [];

        foreach ($this->sources() as $source) {
            $choices = [...$choices, ...$source->choicesFor($actor)];
        }

        return $choices;
    }

    /**
     * The controls for starting a chat, when a domain supplies them.
     *
     * @param  Request  $request
     * @return Option<NewChatStartSectionData>
     */
    public function startSection(Request $request): Option
    {
        $source = Option::fromArraysValue($this->sources(), 0);

        return $source->map(
            static fn (ProjectChoiceSource $source): NewChatStartSectionData => $source->startSection($request),
        );
    }

    /**
     * The event groups that change the choices of any domain that offers projects.
     *
     * @return list<class-string>
     */
    public function reloadSignals(): array
    {
        return $this->reloadSignals->signalsOf(...array_map(get_class(...), $this->sources()));
    }

    /**
     * The event groups that change the controls for starting a chat.
     *
     * @param  Request  $request
     * @return list<class-string>
     */
    public function startSignals(Request $request): array
    {
        $source = Option::fromArraysValue($this->sources(), 0);

        return $source
            ->map(static fn (ProjectChoiceSource $source): array => $source->startSignals($request))
            ->getOrElse([]);
    }

    /**
     * Whether any domain that offers projects lets the actor choose the project and the folder of it.
     *
     * @param  string  $project
     * @param  Option<string>  $folder
     * @return bool
     */
    public function offers(string $project, Option $folder = new None()): bool
    {
        return array_any(
            $this->sources(),
            static fn (ProjectChoiceSource $source): bool => $source->offers($project, $folder),
        );
    }

    /**
     * The project a chat may start in, which refuses one nobody offers.
     */
    public function requireOffered(string $project): string
    {
        if (! $this->offers($project)) {
            throw ChatStartRefused::unknownProject();
        }

        return $project;
    }

    /**
     * The project the agent of the actor works in now, from the first domain that gives one; none while it works in
     * none.
     *
     * @param  string  $actorId
     * @return Option<ProjectLocationData>
     */
    public function locationOf(string $actorId): Option
    {
        foreach ($this->sources() as $source) {
            $location = $source->locationOf($actorId);

            if ($location->isDefined()) {
                return $location;
            }
        }

        return None::create();
    }

    /**
     * What the running domains give to choose projects from.
     *
     * @return list<ProjectChoiceSource>
     */
    private function sources(): array
    {
        return $this->journal->extensions()->implementing(ProjectChoiceSource::class)->make();
    }
}
