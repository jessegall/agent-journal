<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;

final readonly class RoutineRecord
{
    /**
     * @template T of object
     *
     * @param  class-string<T>  $reader
     * @return T
     */
    public static function reader(string $reader, string $key, object $scope): object
    {
        $context = ResolverContext::of([$key => $scope]);

        return ResolverFactory::build($reader, $context);
    }

    /**
     * @template T of object
     *
     * @param  class-string<T>  $reader
     * @return T
     */
    public static function readerForId(string $reader, string $key, string $id): object
    {
        $scope = new RoutineRecordId($id);

        return self::reader($reader, $key, $scope);
    }
}
