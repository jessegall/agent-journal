<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Journal;
use App\Engine\Records\Contracts\AudienceSource;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Enums\AudienceType;
use App\Engine\Records\Exceptions\ShareRefused;

/**
 * Finds the audiences an actor belongs to, and the one it names to share a record with.
 */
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
            if ($audience->type->is(AudienceType::Project)) {
                return $audience;
            }
        }

        throw ShareRefused::outsideProject();
    }
}
