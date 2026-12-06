<?php

declare(strict_types=1);

namespace App\Support\Resolver\Contracts;

use Illuminate\Database\Eloquent\Model;
use PhpOption\Option;

/**
 * A record resolver that resolves the record, or none when it is absent.
 *
 * @template T of Model
 *
 * @extends RecordsResolver<Option<T>>
 */
interface OptionResolver extends RecordsResolver
{
    /**
     * @return Option<T>
     */
    public function resolve(): Option;
}
