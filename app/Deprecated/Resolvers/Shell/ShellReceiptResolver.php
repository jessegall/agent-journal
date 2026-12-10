<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Shell;

use App\Deprecated\Shell\Models\ShellReceipt;
use App\Deprecated\Shell\ReceiptCaller;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ShellReceipt records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShellReceipt>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method ShellReceiptResolver<T> byId(string $id)
 * @method ShellReceiptResolver<T> byIds(list<string> $ids)
 * @method ShellReceiptResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ShellReceiptResolver<T> ignoringMissing()
 * @method ShellReceiptResolver<T> oldestFirst()
 * @method ShellReceiptResolver<T> dueForExpiry(int $limit)
 * @method ShellReceiptResolver<T> ofRequest(string $command, string $requestKey)
 * @method ShellReceiptResolver<T> ofCaller(ReceiptCaller $caller)
 * @method ShellReceiptResolver<T> withRequestKey(string $requestKey)
 * @method ShellReceiptResolver<T> withContractMajor(int $major)
 * @method ShellReceiptResolver<T> newestCreatedFirst()
 * @method ShellReceiptResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ShellReceiptResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ShellReceiptResolver<T> newestFirst()
 * @method ShellReceiptResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
 */
class ShellReceiptResolver extends ModelResolver
{
    /**
     * @return class-string<ShellReceipt>
     */
    public static function modelClass(): string
    {
        return ShellReceipt::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return ShellReceiptResolver<ShellReceipt>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ShellReceiptResolver<Option<ShellReceipt>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ShellReceiptResolver<Collection<int, ShellReceipt>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ShellReceiptResolver<LengthAwarePaginator<int, ShellReceipt>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
