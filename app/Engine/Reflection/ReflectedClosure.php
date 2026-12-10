<?php

declare(strict_types=1);

namespace App\Engine\Reflection;

use PhpOption\Option;

/**
 * @deprecated
 */
final readonly class ReflectedClosure
{
    /**
     * @param  list<ReflectedParameter>  $parameters
     * @param  Option<DeclaredType>  $returnType
     */
    public function __construct(public array $parameters, public Option $returnType) {}
}
