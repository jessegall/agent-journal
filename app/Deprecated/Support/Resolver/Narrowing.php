<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver;

use ReflectionParameter;

/**
 * One narrowing a resolver answers: the model scope it applies by name, or the relation whose key it matches.
 *
 * @deprecated
 */
final readonly class Narrowing
{
    /**
     * @param  string  $target  the model scope's name, or the relation's
     * @param  list<ReflectionParameter>  $values  a scope's parameters after its query, as a caller passes them
     * @param  string  $idName  a relation narrowing's one parameter: the related record's id
     */
    public function __construct(
        public string $target,
        public bool $isRelation,
        public array $values = [],
        public string $idName = '',
    ) {}
}
