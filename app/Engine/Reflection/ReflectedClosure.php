<?php

declare(strict_types=1);

namespace App\Engine\Reflection;

use App\Engine\Options\None;
use App\Engine\Options\Option;

final readonly class ReflectedClosure
{
    /**
     * @param  list<ReflectedParameter>  $parameters
     * @param  Option<DeclaredType>  $returnType
     */
    public function __construct(public array $parameters, public Option $returnType = new None()) {}
}
