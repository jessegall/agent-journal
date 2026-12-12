<?php

declare(strict_types=1);

namespace Tests\Architecture\Engine;

/**
 * One fixture a rule proves itself on: the files it judges, exactly what it must find there, and, for a rule whose
 * tool fixes it, exactly what it still finds once that tool ran on them (empty when the tool fixes it all).
 */
final readonly class FixtureCase
{
    /**
     * @param  list<string>  $paths  folders and files relative to the project, under tests/Fixtures
     * @param  list<mixed>  $expected  what the rule's validate() gives on those files
     * @param  list<mixed>|null  $leftAfterTool  what it gives after the rule's tool ran; null when no tool proof
     * @param  ArchitectureValidator<mixed>|null  $configuredValidator  the rule built with the fixture's own settings, when it needs any
     */
    public function __construct(
        public string $name,
        public array $paths,
        public array $expected,
        public array|null $leftAfterTool = null,
        public ArchitectureValidator|null $configuredValidator = null,
    ) {}
}
