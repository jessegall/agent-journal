<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers\Concerns;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Domain\Documents\Models\TextUpload;
use Domain\Documents\Resolvers\TextUploadResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of TextUploadResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait TextUploadResolverIdeSupport
{
    /**
     * @return class-string<TextUpload>
     */
    public static function modelClass(): string
    {
        return TextUpload::class;
    }

    /**
     * The TextUpload of the id; a missing one is refused by name.
     *
     * @return TextUploadResolver<TextUpload>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The TextUpload of the id, or none.
     *
     * @return TextUploadResolver<Option<TextUpload>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every TextUpload of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return TextUploadResolver<Collection<int, TextUpload>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
