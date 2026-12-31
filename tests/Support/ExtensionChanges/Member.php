<?php

declare(strict_types=1);

namespace Tests\Support\ExtensionChanges;

/**
 * A member of a class or a component that other code can use.
 */
final readonly class Member
{
    /**
     * @param  string  $name  as it is written after the class, such as write, $title or a case
     * @param  string  $full  its signature with full class names, which versions are compared by
     * @param  string  $short  its signature as a reader sees it
     * @param  bool  $isDemanded  whether code that implements or fills in its owner must give it
     * @param  bool  $isProtected  whether only a class that extends its owner can use it
     * @param  bool  $isDocumented  whether a doc comment gives its types
     * @param  list<array{named: string, default: string}>  $parameters  of a method, the default empty for none
     * @param  string  $head  of a method, its words, name and return type
     */
    public function __construct(
        public string $name,
        public string $full,
        public string $short,
        public bool $isDemanded = false,
        public bool $isProtected = false,
        public bool $isDocumented = false,
        public array $parameters = [],
        public string $head = '',
    ) {}
}
