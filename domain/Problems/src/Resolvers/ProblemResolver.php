<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers;

use App\Actors\ActorReference;
use App\Messages\Models\Message;
use App\Models\Support\JournalBuilder;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Problems\Data\ProblemSubject;
use Domain\Problems\Enums\ProblemStatus;
use Domain\Problems\Models\Problem;
use Domain\Problems\Resolvers\Scopes\ProblemResolverScopes;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Problem records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Problem>
 */
class ProblemResolver extends ModelResolver
{
    use ProblemResolverScopes;

    /**
     * @return class-string<Problem>
     */
    public static function modelClass(): string
    {
        return Problem::class;
    }

    /**
     * The Problem of the id; a missing one is refused by name.
     *
     * @return ProblemResolver<Problem>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Problem of the id, or none.
     *
     * @return ProblemResolver<Option<Problem>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Problem of the ids, in key order; a missing one is refused by name.
     *
     * @return ProblemResolver<Collection<int, Problem>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The subject's active occurrence, locked for update; none when the subject has no open problem.
     *
     * @return ScopedRecordSelection<Problem>
     */
    public static function active(ProblemSubject $subject): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->activeFor($subject));
    }

    /**
     * Whether the message is a problem handoff sent to the reader.
     *
     * @return ProblemResolver<bool>
     */
    public static function isHandoffMessage(ActorReference $reader, string $messageId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsHandoffMessage($query, $reader, $messageId));
    }

    /**
     * @param  JournalBuilder<Problem>  $query
     */
    private static function readIsHandoffMessage(JournalBuilder $query, ActorReference $reader, string $messageId): bool
    {
        $message = new RecordIdentity(Message::linkType(), $messageId);

        return $query->handedTo($reader)->withMessage($message)->exists();
    }

    /**
     * How many problems closed with this status.
     *
     * @return ProblemResolver<int>
     */
    public static function countClosedAs(ProblemStatus $status): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readCountClosedAs($query, $status));
    }

    /**
     * @param  JournalBuilder<Problem>  $query
     */
    private static function readCountClosedAs(JournalBuilder $query, ProblemStatus $status): int
    {
        return $query->closedAs($status)->count();
    }

    /**
     * How many active problems the owner hid.
     *
     * @return ProblemResolver<int>
     */
    public static function countHiddenFrom(ActorReference $owner): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readCountHiddenFrom($query, $owner));
    }

    /**
     * @param  JournalBuilder<Problem>  $query
     */
    private static function readCountHiddenFrom(JournalBuilder $query, ActorReference $owner): int
    {
        return $query->active()->hiddenFrom($owner)->count();
    }

    /**
     * Which of these keys an active problem holds.
     *
     * @param  list<string>  $keys
     * @return ProblemResolver<list<string>>
     */
    public static function activeKeysAmong(array $keys): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readActiveKeysAmong($query, $keys));
    }

    /**
     * @param  JournalBuilder<Problem>  $query
     * @param  list<string>  $keys
     * @return list<string>
     */
    private static function readActiveKeysAmong(JournalBuilder $query, array $keys): array
    {
        $activeKeys = $query->active()->ofActiveKeys($keys)->pluck('active_key')->all();

        return self::idsOf($activeKeys);
    }
}
