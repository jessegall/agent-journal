<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\CurrentActor;
use Illuminate\Container\Attributes\Scoped;

/**
 * The agents a user publishes the newest files to.
 */
#[Scoped]
final class PublishAgentFilesRequest extends PublicationRequest
{
    /**
     * Whether the viewer may publish for every one of the actors: their own agents, or any for an owner of the journal.
     */
    public function authorize(CurrentActor $current, ActorUserReader $users): bool
    {
        $viewer = $current->actor();

        return $this->collect('actors')->every(
            static fn (mixed $actorId): bool => is_string($actorId) && $users->manages($viewer, $actorId),
        );
    }

    /**
     * The agents must be a list of actor ids.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'actors' => ['required', 'array'],
            'actors.*' => ['string', 'ulid'],
        ];
    }

    /**
     * The ids of the agents to publish to.
     *
     * @return list<string>
     */
    public function actorIds(): array
    {
        return array_values($this->validated('actors'));
    }
}
