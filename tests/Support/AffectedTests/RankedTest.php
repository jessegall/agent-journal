<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

/**
 * A test file a change reached, with how far out and how closely.
 */
final readonly class RankedTest
{
    /**
     * @param  string  $file  the test file relative to the project root
     * @param  string  $class  the test class it declares
     * @param  list<string>  $methods  its test methods
     * @param  int  $step  the ring it was reached in, 0 for a changed test itself
     * @param  int  $connections  how many of the ring's classes it names
     */
    public function __construct(
        public string $file,
        public string $class,
        public array $methods,
        public int $step,
        public int $connections,
    ) {}

    /**
     * Whether it is a file of tests of the frontend, which is run whole.
     */
    public function isOfFrontend(): bool
    {
        return FrontendModules::isTest($this->file);
    }
}
