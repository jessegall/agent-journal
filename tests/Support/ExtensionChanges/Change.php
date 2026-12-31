<?php

declare(strict_types=1);

namespace Tests\Support\ExtensionChanges;

/**
 * One difference between two versions in what an extension can use.
 */
final readonly class Change
{
    /**
     * @param  string  $door  the full name of the class or component, followed by ::member for one member
     * @param  string  $before  empty for something new
     * @param  string  $after  empty for something removed
     * @param  bool  $isBreaking  whether code of an extension may have to change for it
     * @param  bool  $isOption  whether a method only takes more than before and every call still works
     */
    public function __construct(
        public string $door,
        public string $before,
        public string $after,
        public bool $isBreaking,
        public bool $isOption = false,
    ) {}
}
