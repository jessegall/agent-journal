<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Domains\Concerns\ComparesInstances;
use App\Engine\Domains\Contracts\InstanceComparator;
use App\Engine\Domains\DomainModel;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Exceptions\RecordReferenceMalformed;
use Illuminate\Database\Eloquent\Relations\Relation;
use Override;

/**
 * A record of any domain named by its type and id, written type:id.
 */
final readonly class RecordReference implements InstanceComparator
{
    use ComparesInstances;

    private const string SEPARATOR = ':';

    /**
     * The type of a reference to an actor, which is no record of its own.
     */
    private const string ACTOR = 'actor';

    public function __construct(public string $type, public string $id) {}

    /**
     * The reference a text such as note:01J... writes.
     */
    public static function fromText(string $text): self
    {
        return self::findInText($text)->getOrThrow(RecordReferenceMalformed::for($text));
    }

    /**
     * The reference a text such as note:01J... writes; none for a text that writes no reference.
     *
     * @param  string  $text
     * @return Option<self>
     */
    public static function findInText(string $text): Option
    {
        $segments = explode(self::SEPARATOR, $text, 2);

        if (self::isNotTwoSegments($segments)) {
            return None::create();
        }

        $class = Relation::getMorphedModel($segments[0]);

        if ($class === null) {
            $type = $segments[0];
        } else {
            $type = Relation::getMorphAlias($class);
        }

        return new Some(new self((string) $type, $segments[1]));
    }

    /**
     * The reference to the record.
     */
    public static function of(RootModel $record): self
    {
        return new self($record->getMorphClass(), (string) $record->getKey());
    }

    /**
     * The reference to the record of the class with the id, for a record that is not read.
     *
     * @param  class-string<DomainModel>  $class
     * @param  string  $id
     * @return self
     */
    public static function to(string $class, string $id): self
    {
        $type = new $class()->getMorphClass();

        return new self($type, $id);
    }

    /**
     * The reference to the actor with the id, of whatever type it is: a user or an agent.
     */
    public static function toActor(string $actorId): self
    {
        return new self(self::ACTOR, $actorId);
    }

    /**
     * Whether the reference names a record of the class.
     *
     * @param  class-string<DomainModel>  $class
     * @return bool
     */
    public function isOf(string $class): bool
    {
        return $this->type === new $class()->getMorphClass();
    }

    /**
     * The reference as text, type and id joined.
     */
    public function toText(): string
    {
        return $this->type.self::SEPARATOR.$this->id;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function equals(InstanceComparator $other): bool
    {
        return $other instanceof self
            && $this->type === $other->type
            && $this->id === $other->id;
    }

    /**
     * Whether the text did not split into a type and an id.
     *
     * @param  array<array-key, mixed>  $segments
     * @return bool
     */
    private static function isNotTwoSegments(array $segments): bool
    {
        return count($segments) !== 2
            || Option::fromValue($segments[0])->isEmpty()
            || Option::fromValue($segments[1])->isEmpty();
    }
}
