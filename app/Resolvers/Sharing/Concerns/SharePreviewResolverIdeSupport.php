<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Concerns;

use App\Resolvers\Sharing\SharePreviewResolver;
use App\Sharing\Models\SharePreview;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of SharePreviewResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait SharePreviewResolverIdeSupport
{
    /**
     * @return class-string<SharePreview>
     */
    public static function modelClass(): string
    {
        return SharePreview::class;
    }

    /**
     * The SharePreview of the id; a missing one is refused by name.
     *
     * @return SharePreviewResolver<SharePreview>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The SharePreview of the id, or none.
     *
     * @return SharePreviewResolver<Option<SharePreview>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every SharePreview of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return SharePreviewResolver<Collection<int, SharePreview>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
