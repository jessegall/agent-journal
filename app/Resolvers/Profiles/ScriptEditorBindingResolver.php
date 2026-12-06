<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Actors\ActorReference;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\Models\ScriptEditorBinding;
use App\Profiles\ProfileKey;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Profiles\Generated\ScriptEditorBindingResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ScriptEditorBinding records a caller may read: every method reads within them.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ScriptEditorBinding>
 */
class ScriptEditorBindingResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ScriptEditorBindingResolverMakers<T>
     */
    use ScriptEditorBindingResolverMakers;

    /**
     * The ScriptEditorBinding records named forAgent.
     *
     * @return ScopedRecords<ScriptEditorBinding, ScriptEditorBindingResolver<ScriptEditorBinding> & RecordResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Option<ScriptEditorBinding>> & OptionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>> & CollectionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>> & PaginatorResolver<ScriptEditorBinding>>
     */
    public static function forAgent(ProfileKey $profile, ActorReference $actor): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->current()->forProfile($profile)->ofAgent($actor->id))
            ->refusing(ProfileDraftRefused::scriptEditorNotBound());
    }

    /**
     * The ScriptEditorBinding records named currentFor.
     *
     * @return ScopedRecords<ScriptEditorBinding, ScriptEditorBindingResolver<ScriptEditorBinding> & RecordResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Option<ScriptEditorBinding>> & OptionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>> & CollectionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>> & PaginatorResolver<ScriptEditorBinding>>
     */
    public static function currentFor(ProfileKey $profile, string $owner): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->current()->forProfile($profile)->ofOwner($owner));
    }

    /**
     * The ScriptEditorBinding records named currentForAgent.
     *
     * @return ScopedRecords<ScriptEditorBinding, ScriptEditorBindingResolver<ScriptEditorBinding> & RecordResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Option<ScriptEditorBinding>> & OptionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>> & CollectionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>> & PaginatorResolver<ScriptEditorBinding>>
     */
    public static function currentForAgent(string $agent): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->current()->ofAgent($agent));
    }

    /**
     * The ScriptEditorBinding records named forInbox.
     *
     * @return ScopedRecords<ScriptEditorBinding, ScriptEditorBindingResolver<ScriptEditorBinding> & RecordResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Option<ScriptEditorBinding>> & OptionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<Collection<int, ScriptEditorBinding>> & CollectionResolver<ScriptEditorBinding>, ScriptEditorBindingResolver<LengthAwarePaginator<int, ScriptEditorBinding>> & PaginatorResolver<ScriptEditorBinding>>
     */
    public static function forInbox(string $inbox): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofInbox($inbox));
    }
}
