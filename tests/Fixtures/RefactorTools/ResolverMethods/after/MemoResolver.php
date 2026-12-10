<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResolverMethods;

use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\PaginatorResolver;
use App\Support\Resolver\Enums\ReadLock;

/**
 * The resolver of the memo model, before its methods are written as @method lines.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Memo>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method MemoResolver<T> byId(string $id)
 * @method MemoResolver<T> byIds(list<string> $ids)
 * @method MemoResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method MemoResolver<T> ignoringMissing()
 * @method MemoResolver<T> titled(string $title)
 */
final class MemoResolver extends ModelResolver
{
    public static function modelClass(): string
    {
        return Memo::class;
    }
    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return MemoResolver<Memo>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }
    /**
     * The record of the id, or none.
     *
     * @return MemoResolver<Option<Memo>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }
    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return MemoResolver<Collection<int, Memo>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return MemoResolver<LengthAwarePaginator<int, Memo>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
