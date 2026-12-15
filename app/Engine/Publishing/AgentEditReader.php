<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Publishing\Dtos\EditedText;
use App\Engine\Publishing\Models\RemovedText;
use Closure;
use PhpOption\Option;
use PhpOption\Some;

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
    public function isAgentEdit(Option $actorId): bool
    {
        return $actorId->flatMap($this->actors->findActor(...))->filter($this->isNoUser(...))->isDefined();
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
     * The keys of the texts whose last removal was an agent's.
     *
     * @return list<string>
     */
    public function removedKeys(): array
    {
        $lastRemovals = RemovedText::query()->oldestFirst()->get()->keyBy('key');

        return $lastRemovals->filter($this->isAgentRemoval(...))->keys()->map(strval(...))->values()->all();
    }

    /**
     * The text as it is now, or the published one when an agent changed it last.
     *
     * @param  EditedText  $edited
     * @param  Option<string>  $published
     * @return Option<string>
     */
    private function textOf(EditedText $edited, Option $published): Option
    {
        if ($this->isAgentEdit($edited->authorId)) {
            return $published;
        }

        return new Some($edited->text);
    }

    /**
     * Whether an agent removed the text.
     */
    private function isAgentRemoval(RemovedText $removed): bool
    {
        return $this->isAgentEdit(new Some($removed->actor_id));
    }

    /**
     * Whether the actor is not a user.
     */
    private function isNoUser(Actor $actor): bool
    {
        return ! $this->users->includes($actor);
    }

    /**
     * The keys of the texts an agent removed last, other than the keys of the texts given.
     *
     * @param  array<string, EditedText>  $current
     * @return list<string>
     */
    private function removedKeysBesides(array $current): array
    {
        $currentKeys = array_keys($current);

        return array_values(array_diff($this->removedKeys(), $currentKeys));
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
            foreach ($this->textOf($edited, $published($key)) as $kept) {
                $given[$key] = $kept;
            }
        }

        return $given;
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
