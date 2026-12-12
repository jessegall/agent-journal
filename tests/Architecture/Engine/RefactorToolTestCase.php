<?php

declare(strict_types=1);

namespace Tests\Architecture\Engine;

/**
 * The tests a refactor tool holds in its own file: a tool's tests() gives an anonymous class extending this one.
 */
abstract class RefactorToolTestCase extends SelfTestCase
{
    /**
     * The fixtures the tool proves itself on; ArchitectureTest runs the tool over each and compares every file with its
     * recorded copy after the tool.
     *
     * @return list<ToolFixtureCase>
     */
    public function fixtures(): array
    {
        return [];
    }
}
