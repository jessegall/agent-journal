<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers\Concerns;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of DocumentResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait DocumentResolverIdeSupport
{
    /**
     * @return class-string<Document>
     */
    public static function modelClass(): string
    {
        return Document::class;
    }

    /**
     * The Document of the id; a missing one is refused by name.
     *
     * @return DocumentResolver<Document>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Document of the id, or none.
     *
     * @return DocumentResolver<Option<Document>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Document of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return DocumentResolver<Collection<int, Document>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
