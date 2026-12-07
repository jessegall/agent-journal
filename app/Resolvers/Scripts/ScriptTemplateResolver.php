<?php

declare(strict_types=1);

namespace App\Resolvers\Scripts;

use App\Scripts\Models\ScriptTemplate;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ScriptTemplate records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ScriptTemplate>
 *
 * @method ScriptTemplateResolver<ScriptTemplate> one(string $id)
 * @method ScriptTemplateResolver<Option<ScriptTemplate>> option(string $id)
 * @method ScriptTemplateResolver collection(string ...$ids)
 * @method ScriptTemplateResolver paginator(RecordPage $page, string ...$ids)
 *
 * @phpstan-method ScriptTemplateResolver<Collection<int, ScriptTemplate>> collection(string ...$ids)
 * @phpstan-method ScriptTemplateResolver<LengthAwarePaginator<int, ScriptTemplate>> paginator(RecordPage $page, string ...$ids)
 */
class ScriptTemplateResolver extends ModelResolver
{
    /**
     * @return class-string<ScriptTemplate>
     */
    public static function modelClass(): string
    {
        return ScriptTemplate::class;
    }
}
