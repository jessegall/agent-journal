<?php

declare(strict_types=1);

namespace App\Support\Resolver\Contracts;

use Illuminate\Database\Eloquent\Model;

/**
 * A record resolver that resolves the one record.
 *
 * @template-covariant T of Model
 *
 * @extends RecordsResolver<T>
 */
interface RecordResolver extends RecordsResolver
{
    /**
     * @return T
     */
    public function resolve(): Model;
}
