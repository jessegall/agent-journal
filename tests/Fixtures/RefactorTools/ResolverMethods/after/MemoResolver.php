<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResolverMethods;

use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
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
 * @method static MemoResolver<Memo> one(string $id)
 * @method static MemoResolver<Option<Memo>> option(string $id)
 * @method static MemoResolver<Collection<int, Memo>> collection(string|iterable<mixed> ...$ids)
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
}
