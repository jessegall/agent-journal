<?php

declare(strict_types=1);

namespace App\Resolvers\Messages\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * The scopes of UploadResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait UploadResolverScopes
{
    public const Closure OF_MESSAGES = self::scopeOfMessages(...);

    public const Closure UNSENT_AMONG = self::scopeUnsentAmong(...);

    public const Closure UNSENT = self::scopeUnsent(...);

    public const Closure SENT = self::scopeSent(...);

    public const Closure ACROSS_ACTORS = self::scopeAcrossActors(...);

    public const Closure OWNED_BY = self::scopeOwnedBy(...);

    public const Closure BY_ACTOR = self::scopeByActor(...);

    public const Closure FOR_ACTOR = self::scopeForActor(...);

    public const Closure ACROSS_OWNERS = self::scopeAcrossOwners(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfMessages(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Builder $messages) => $query->ofMessages($messages), $input->messages);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUnsentAmong(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $ids) => $query->unsentAmong($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUnsent(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->unsent());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeSent(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->sent());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAcrossActors(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossActors());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOwnedBy(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->ownedBy($actor), $input->actor);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeByActor(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->byActor($actor), $input->actor);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeForActor(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->forActor());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAcrossOwners(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossOwners());
    }
}
