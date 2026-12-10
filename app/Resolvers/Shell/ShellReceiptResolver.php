<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Resolvers\Shell\Concerns\ShellReceiptResolverIdeSupport;
use App\Resolvers\Shell\Scopes\ShellReceiptResolverScopes;
use App\Shell\Models\ShellReceipt;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Shell\ReceiptCaller;
use Carbon\CarbonImmutable;

/**
 * The ShellReceipt records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShellReceipt>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static ShellReceiptResolver<ShellReceipt> one(string $id)
 * @method static ShellReceiptResolver<Option<ShellReceipt>> option(string $id)
 * @method static ShellReceiptResolver<Collection<int, ShellReceipt>> collection(string|iterable ...$ids)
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
}
