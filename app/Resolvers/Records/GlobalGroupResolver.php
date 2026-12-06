<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\GlobalGroup;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Records\Generated\GlobalGroupResolverMakers;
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
 * The GlobalGroup records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in GlobalGroupResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<GlobalGroup>
 *
 * @method static GlobalGroupResolver<GlobalGroup> & RecordResolver<GlobalGroup> oneById(string $id)
 * @method static GlobalGroupResolver<Option<GlobalGroup>> & OptionResolver<GlobalGroup> optionalById(string $id)
 * @method static GlobalGroupResolver<Collection<int, GlobalGroup>> & CollectionResolver<GlobalGroup> manyById(string ...$ids)
 * @method static GlobalGroupResolver<LengthAwarePaginator<int, GlobalGroup>> & PaginatorResolver<GlobalGroup> pageById(RecordPage $page, string ...$ids)
 */
class GlobalGroupResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use GlobalGroupResolverMakers<T>
     */
    use GlobalGroupResolverMakers;
}
