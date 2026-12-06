<?php

declare(strict_types=1);

namespace App\Resolvers\Scripts;

use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Scripts\Generated\ScriptTemplateResolverMakers;
use App\Scripts\Models\ScriptTemplate;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ScriptTemplate records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ScriptTemplateResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<ScriptTemplate>
 *
 * @method static ScriptTemplateResolver<ScriptTemplate> & RecordResolver<ScriptTemplate> oneById(string $id)
 * @method static ScriptTemplateResolver<Option<ScriptTemplate>> & OptionResolver<ScriptTemplate> optionalById(string $id)
 * @method static ScriptTemplateResolver<Collection<int, ScriptTemplate>> & CollectionResolver<ScriptTemplate> manyById(string ...$ids)
 * @method static ScriptTemplateResolver<LengthAwarePaginator<int, ScriptTemplate>> & PaginatorResolver<ScriptTemplate> pageById(RecordPage $page, string ...$ids)
 * @method static ScriptTemplateResolver<ScriptTemplate> lockedForChange(RecordIdentity $template)
 */
class ScriptTemplateResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ScriptTemplateResolverMakers<T>
     */
    use ScriptTemplateResolverMakers;

    /**
     * The script template with this id, locked for a change.
     *
     * @return ScriptTemplateResolver<ScriptTemplate>
     */
    protected static function scopeLockedForChange(RecordIdentity $template): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedForChange($query, $template));
    }

    /**
     * @param  JournalBuilder<ScriptTemplate>  $query
     */
    private static function readLockedForChange(JournalBuilder $query, RecordIdentity $template): ScriptTemplate
    {
        return $query->locked()->whereKey($template->id)->firstOrFail();
    }
}
