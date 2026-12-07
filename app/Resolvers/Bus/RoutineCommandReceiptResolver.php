<?php

declare(strict_types=1);

namespace App\Resolvers\Bus;

use App\Bus\Routines\Models\RoutineCommandReceipt;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * @template T = mixed
 *
 * @extends ModelResolver<T, RoutineCommandReceipt>
 *
 * @method RoutineCommandReceiptResolver<RoutineCommandReceipt> one(string $id)
 * @method RoutineCommandReceiptResolver<Option<RoutineCommandReceipt>> option(string $id)
 * @method RoutineCommandReceiptResolver collection(string ...$ids)
 * @method RoutineCommandReceiptResolver paginator(RecordPage $page, string ...$ids)
 *
 * @phpstan-method RoutineCommandReceiptResolver<Collection<int, RoutineCommandReceipt>> collection(string ...$ids)
 * @phpstan-method RoutineCommandReceiptResolver<LengthAwarePaginator<int, RoutineCommandReceipt>> paginator(RecordPage $page, string ...$ids)
 */
final class RoutineCommandReceiptResolver extends ModelResolver
{
    /**
     * @return class-string<RoutineCommandReceipt>
     */
    public static function modelClass(): string
    {
        return RoutineCommandReceipt::class;
    }
}
