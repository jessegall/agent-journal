<?php

declare(strict_types=1);

namespace App\Resolvers\Messages;

use App\Messages\Models\Upload;
use App\Resolvers\Messages\Scopes\UploadResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Upload records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Upload>
 */
class UploadResolver extends ModelResolver
{
    use UploadResolverScopes;

    /**
     * @return class-string<Upload>
     */
    public static function modelClass(): string
    {
        return Upload::class;
    }

    /**
     * The Upload of the id; a missing one is refused by name.
     *
     * @return UploadResolver<Upload>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Upload of the id, or none.
     *
     * @return UploadResolver<Option<Upload>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Upload of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return UploadResolver<Collection<int, Upload>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
