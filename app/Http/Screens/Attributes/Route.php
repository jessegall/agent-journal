<?php

declare(strict_types=1);

namespace App\Http\Screens\Attributes;

use App\Engine\Attributes\KeyedByName;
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
     * @param  bool  $isSensitive  whether nothing may keep, log or refer to the page
     * @param  array<string, string>  $patterns  what a value of the address may hold, by its name, when it is more than one step
     */
    public function __construct(
        public string $path,
        public string $name,
        public array $middleware = [],
        public bool $isSensitive = false,
        #[KeyedByName('the name of each value of the address')]
        public array $patterns = [],
    ) {}
}
