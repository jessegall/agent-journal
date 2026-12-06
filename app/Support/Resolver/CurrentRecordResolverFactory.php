<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use Illuminate\Database\Eloquent\Model;

/**
 * A subject with a record of the request in hand, such as the signed-in user.
 *
 * @template T of Model
 *
 * @extends RecordResolverFactory<T>
 */
interface CurrentRecordResolverFactory extends RecordResolverFactory
{
    /**
     * @return RecordResolver<T>|OptionResolver<T>
     */
    public static function current(): RecordResolver|OptionResolver;
}
