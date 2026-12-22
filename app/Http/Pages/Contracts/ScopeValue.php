<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;

/**
 * The value a page's scope is given, read from the request the page answers.
 */
interface ScopeValue
{
    /**
     * The value for the request: one value, or a list such as the ids of the records the page lists.
     *
     * @param  Request  $request
     * @param  Container  $container  for a value that a service works out
     * @return string|list<string>
     */
    public function of(Request $request, Container $container): string|array;
}
