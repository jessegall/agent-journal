<?php

declare(strict_types=1);

namespace App\Support\Resolver\Contracts;

/**
 * A resolver of records, which answers whether a record with a key is among what it resolves.
 *
 * @template-covariant T
 *
 * @extends Resolver<T>
 */
interface RecordsResolver extends Resolver
{
    /**
     * Whether the records it resolves hold the record of this id.
     */
    public function holds(string $id): bool;
}
