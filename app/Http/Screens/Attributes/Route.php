<?php

declare(strict_types=1);

namespace App\Http\Screens\Attributes;

use Attribute;

/**
 * The address a page opens at, its route's name and the middleware it runs through beside that of every page.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Route
{
    /**
     * @param  string  $path
     * @param  string  $name
     * @param  list<string>  $middleware
     */
    public function __construct(public string $path, public string $name, public array $middleware = []) {}
}
