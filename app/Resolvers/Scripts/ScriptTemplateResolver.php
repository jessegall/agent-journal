<?php

declare(strict_types=1);

namespace App\Resolvers\Scripts;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Scripts\Generated\ScriptTemplateResolverMakers;
use App\Scripts\Models\ScriptTemplate;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;

/**
 * The ScriptTemplate records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ScriptTemplateResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<ScriptTemplate>
 */
class ScriptTemplateResolver extends ModelResolver implements ResolvesRecordsContract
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
    public static function lockedForChange(RecordIdentity $template): self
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
