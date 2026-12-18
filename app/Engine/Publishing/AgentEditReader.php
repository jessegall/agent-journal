<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Publishing\Dto\EditedText;
use App\Engine\Publishing\Models\RemovedText;
use Closure;

/**
 * Reads which texts of the agents' files an agent wrote or removed last, which wait for a user's review before they
 * publish by themselves.
 */
final readonly class AgentEditReader
{
    public function __construct(private ActorResolver $actors, private UserActorType $users) {}

    /**
     * Whether the actor who changed a text is no user; a text nobody is known to have changed counts as a user's.
     *
     * @param  Option<string>  $actorId
     * @return bool
     */
    public function isAgentEdit(Option $actorId = new None()): bool
    {
        return $actorId->flatMap($this->actors->findActor(...))->filterNot($this->isUser(...))->isDefined();
    }

    /**
     * The texts a version that publishes by itself gives, by key: each current text, but the published one where an
     * agent changed it last and none where an agent added it, then the published text of each key an agent removed.
     *
     * @param  array<string, EditedText>  $current
     * @param  Closure(string): Option<string>  $published
     * @return array<string, string>
     */
    public function textsGiven(array $current, Closure $published): array
    {
        $edited = $this->editedTextsGiven($current, $published);
        $removed = $this->removedTextsGiven($current, $published);

        return [
            ...$edited,
            ...$removed,
        ];
    }

    /**
     * Whether the actor is a user.
     */
    private function isUser(Actor $actor): bool
    {
        return $this->users->includes($actor);
    }

    /**
     * The keys of the texts an agent removed last, other than the keys of the texts given. A later removal by a user
     * makes the key a user's.
     *
     * @param  array<string, EditedText>  $current
     * @return list<string>
     */
    private function removedKeysBesides(array $current): array
    {
        $lastRemovals = RemovedText::query()->exceptKeys(array_keys($current))->lastOfEachKey()->get();
        $isAgentAuthor = [];

        foreach ($lastRemovals->pluck('actor_id')->unique() as $authorId) {
            $isAgentAuthor[$authorId] = $this->isAgentEdit(new Some($authorId));
        }

        $agentRemovals = $lastRemovals->filter(static fn (RemovedText $removed): bool => $isAgentAuthor[$removed->actor_id]);

        return $agentRemovals->pluck('key')->values()->all();
    }

    /**
     * The text given for each edited key, by key; a key whose text is gone is left out.
     *
     * @param  array<string, EditedText>  $current
     * @param  Closure(string): Option<string>  $published
     * @return array<string, string>
     */
    private function editedTextsGiven(array $current, Closure $published): array
    {
        $given = [];

        foreach ($current as $key => $edited) {
            foreach ($this->givenTextOf($key, $edited, $published) as $kept) {
                $given[$key] = $kept;
            }
        }

        return $given;
    }

    /**
     * The text of an edit as it is given: the published one for an edit an agent made, else the edited one.
     *
     * @param  string  $key
     * @param  EditedText  $edited
     * @param  Closure(string): Option<string>  $published
     * @return Option<string>
     */
    private function givenTextOf(string $key, EditedText $edited, Closure $published): Option
    {
        if ($this->isAgentEdit($edited->authorId)) {
            return $published($key);
        }

        return new Some($edited->text);
    }

    /**
     * The published text of each key an agent removed last and that is not edited now, by key.
     *
     * @param  array<string, EditedText>  $current
     * @param  Closure(string): Option<string>  $published
     * @return array<string, string>
     */
    private function removedTextsGiven(array $current, Closure $published): array
    {
        $given = [];

        foreach ($this->removedKeysBesides($current) as $key) {
            foreach ($published($key) as $kept) {
                $given[$key] = $kept;
            }
        }

        return $given;
    }
}
