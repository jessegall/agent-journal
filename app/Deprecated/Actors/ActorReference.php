<?php

declare(strict_types=1);

namespace App\Deprecated\Actors;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\Concerns\ComparesTypeAndId;
use App\Deprecated\Actors\Concerns\IdentifiesActor;
use App\Deprecated\Actors\Contracts\Actor;
use App\Deprecated\Actors\Contracts\ActorIdentity;
use App\Deprecated\Actors\Contracts\StoredActor;
use App\Deprecated\Actors\Exceptions\InvalidActorText;
use App\Agents\Models\Agent;
use App\Messages\Contracts\MessageParticipant;
use App\Deprecated\Actors\SystemActor;

/**
 * An actor pointed at by type and id, apart from any request or session: user 3 and agent 3 are different actors.
 *
 * @deprecated
 */
final readonly class ActorReference implements Actor, MessageParticipant
{
    use ComparesTypeAndId;
    use IdentifiesActor;

    private function __construct(
        public string $type,
        public string $id,
    ) {}

    public static function of(ActorIdentity $actor): self
    {
        return new self($actor->actorType(), $actor->actorId());
    }

    public static function forAgent(string $agentId): self
    {
        return new self(Agent::storedType(), $agentId);
    }

    /**
     * Only the domain that owns users and their access names a request's user, after its policy let the user in.
     */
    public static function forUser(string $userId): self
    {
        return new self(User::storedType(), $userId);
    }

    /**
     * The actor of a class by its id, when only the id is at hand.
     *
     * @param  class-string<StoredActor>  $class
     */
    public static function ofClass(string $class, string $id): self
    {
        return new self(self::storedTypeOf($class), $id);
    }

    /**
     * The type an actor class is stored under.
     *
     * @param  class-string<StoredActor>  $class
     */
    public static function storedTypeOf(string $class): string
    {
        return $class::storedType();
    }

    /**
     * An actor written as type:id, such as agent:01jd8x0g9m3qz6v4k2t7r5w1ce, as a command line takes it. Text from
     * outside never names the journal itself.
     *
     * @throws InvalidActorText
     */
    public static function fromText(string $text): self
    {
        if (! preg_match('/^([a-z-]+):([0-9a-hjkmnp-tv-z]{26})$/i', $text, $pieces)) {
            throw InvalidActorText::for($text);
        }

        $type = strtolower($pieces[1]);

        if ($type === SystemActor::TYPE) {
            throw InvalidActorText::for($text);
        }

        return new self($type, strtolower($pieces[2]));
    }

    /**
     * The actor a row's two columns point at, its type and its id, as the journal wrote them.
     */
    public static function fromStoredFields(mixed $type, mixed $id): self|null
    {
        if (! self::hasStoredFields($type, $id)) {
            return null;
        }

        return self::fromStored($type, $id);
    }

    /**
     * @phpstan-assert-if-true =string $type
     * @phpstan-assert-if-true =string $id
     */
    private static function hasStoredFields(mixed $type, mixed $id): bool
    {
        return is_string($type) && is_string($id);
    }

    public static function fromStored(string $type, string $id): self
    {
        return new self($type, $id);
    }

    /**
     * The journal itself, for trusted Core code; text from outside never names it.
     */
    public static function system(): self
    {
        return self::of(new SystemActor());
    }

    public function actorType(): string
    {
        return $this->type;
    }

    public function actorId(): string
    {
        return $this->id;
    }

    public function participantType(): string
    {
        return $this->type;
    }

    public function participantId(): string
    {
        return $this->id;
    }

    /**
     * This actor as text, such as agent:01j..., as a command line takes it
     */
    public function text(): string
    {
        return "{$this->type}:{$this->id}";
    }

    /**
     * This actor as the two fields of a call body that the prefix names, such as recipientType and recipientId.
     *
     * @return array<string, string|int>
     */
    public function asFields(string $prefix): array
    {
        return [
            "{$prefix}Type" => $this->type,
            "{$prefix}Id" => $this->id,
        ];
    }

    /**
     * This actor as the actor_type and actor_id columns of a row.
     *
     * @return array<string, string>
     */
    public function asActorColumns(): array
    {
        return [
            'actor_type' => $this->type,
            'actor_id' => $this->id,
        ];
    }

    /**
     * @return array{type: string, id: string}
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'id' => $this->id,
        ];
    }

    /**
     * Whether this names the same actor as the other reference.
     */
    public function isSameAs(self $other): bool
    {
        return $this->type === $other->type && $this->id === $other->id;
    }

    public function isUser(): bool
    {
        return $this->type === User::storedType();
    }

    public function isAgent(): bool
    {
        return $this->type === Agent::storedType();
    }

    /**
     * Whether this names the agent of this id.
     */
    public function isAgentOf(string $agentId): bool
    {
        return $this->isAgent() && $this->id === $agentId;
    }

    /**
     * Whether this names the journal itself, acting for no user or agent.
     */
    public function isJournal(): bool
    {
        return $this->type === SystemActor::storedType();
    }
}
