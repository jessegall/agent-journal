<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Contracts;

use App\Deprecated\Support\Resolver\ModelResolverConfiguration;
use App\Deprecated\Support\Resolver\Contracts\Resolver;

/**
 * A resolver of records, which answers whether a record with a key is among what it resolves and whether any is there.
 *
 * @template-covariant T
 *
 * @extends Resolver<T>
 *
 * @deprecated
 */
interface RecordsResolver extends Resolver
{
    /**
     * Whether the records it resolves hold the record of this id.
     */
    public function holds(string $id): bool;

    /**
     * Whether any of the records it resolves is there, asked without reading them.
     */
    public function exists(): bool;

    /**
     * The same reader, reading inside the options' scopes and under their lock; the reader machinery calls it, never a
     * consumer.
     */
    public function carrying(ModelResolverConfiguration $options): static;
}
