<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Concerns;

use App\Resolvers\Shell\ShellReceiptResolver;
use App\Shell\Models\ShellReceipt;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of ShellReceiptResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait ShellReceiptResolverIdeSupport
{
    /**
     * @return class-string<ShellReceipt>
     */
    public static function modelClass(): string
    {
        return ShellReceipt::class;
    }

    /**
     * The ShellReceipt of the id; a missing one is refused by name.
     *
     * @return ShellReceiptResolver<ShellReceipt>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ShellReceipt of the id, or none.
     *
     * @return ShellReceiptResolver<Option<ShellReceipt>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ShellReceipt of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ShellReceiptResolver<Collection<int, ShellReceipt>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
