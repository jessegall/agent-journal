<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Journal;
use App\Engine\Records\Contracts\AudienceSource;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Exceptions\ShareRefused;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds the audiences an actor belongs to, and the one it names to share a record with.
 */
#[Scoped]
final readonly class AudienceReader
{
    /**
     * The word for everybody who works in the project of the actor.
     */
    private const string PROJECT = 'project';

    public function __construct(
        private Journal $journal,
        private RecordTypeRegistry $types,
        private ActorResolver $actors,
        private ActorNameReader $names,
    ) {}

    /**
     * What the actor belongs to: itself, and what the domains add, such as the project it works in.
     *
     * @param  string  $actorId
     * @return non-empty-list<Audience>
     */
    public function audiencesOf(string $actorId): array
    {
        $audiences = [Audience::ofActor($actorId)];

        foreach ($this->journal->extensions()->implementing(AudienceSource::class)->make() as $source) {
            array_push($audiences, ...$source->audiencesOf($actorId));
        }

        return $audiences;
    }

    /**
     * The audiences beside the agents a user can share a record with, such as each project.
     *
     * @return list<Audience>
     */
    public function offered(): array
    {
        $offered = [];

        foreach ($this->journal->extensions()->implementing(AudienceSource::class)->make() as $source) {
            array_push($offered, ...$source->offered());
        }

        return $offered;
    }

    /**
     * The names of the audiences, by the id of the actor or the project; one that is gone is left out.
     *
     * @param  list<Audience>  $audiences
     * @return array<string, string>
     */
    public function namesOf(array $audiences): array
    {
        $names = $this->names->namesOf(array_column($audiences, 'id'));

        foreach ($this->journal->extensions()->implementing(AudienceSource::class)->make() as $source) {
            $names += $source->namesOf($audiences);
        }

        return $names;
    }

    /**
     * The audience of the name, as the actor gives it: an agent such as agent:17, or its own project.
     */
    public function named(string $name, string $actorId): Audience
    {
        if ($name === self::PROJECT) {
            return $this->projectOf($actorId);
        }

        $actor = $this->actors->findActor($this->types->actorIdOf($name))
            ->getOrThrow(ShareRefused::unknownAudience($name));

        return Audience::ofActor($actor->actorId());
    }

    /**
     * Everybody who works in the project of the actor; refused while it works in none.
     */
    private function projectOf(string $actorId): Audience
    {
        foreach ($this->audiencesOf($actorId) as $audience) {
            if ($audience->isProject()) {
                return $audience;
            }
        }

        throw ShareRefused::outsideProject();
    }
}
