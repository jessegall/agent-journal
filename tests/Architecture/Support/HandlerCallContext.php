<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * The class a scan is in and the types of the properties its constructor injects, by property name.
 */
final readonly class HandlerCallContext
{
    /**
     * @param  array<string, string>  $injected
     */
    public function __construct(
        public string $class,
        public array $injected,
    ) {}

    public function typeOf(string $property): string|null
    {
        return $this->injected[$property] ?? null;
    }
}
